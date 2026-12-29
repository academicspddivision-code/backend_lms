<?php

namespace App\Http\Controllers\Api\Facilitator;

use App\Exports\FacilitatorReportExport;
use App\Http\Controllers\Api\Concerns\FindsOwnCourse;
use App\Http\Controllers\Controller;
use App\Services\FacilitatorReportService;
use App\Support\CsvExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    use FindsOwnCourse;

    /** dompdf needs about 25 ms per row, so bigger reports have to go to Excel or CSV */
    private const PDF_MAX_ROWS = 800;

    public function __construct(private FacilitatorReportService $report) {}

    /** GET /api/v1/reports/facilitator?course_id=&from=&to=&status= */
    public function show(Request $request): JsonResponse
    {
        return response()->json($this->report->payload($request->user(), $this->filters($request)));
    }

    /** GET /api/v1/reports/facilitator/export?format=csv|xlsx|pdf&sections=laporan,kehadiran,... */
    public function export(Request $request)
    {
        $filters = $this->filters($request);
        $request->validate(['format' => ['required', 'in:csv,xlsx,pdf'], 'sections' => ['nullable', 'string']]);
        $keys = array_values(array_intersect(
            array_keys(FacilitatorReportService::SECTIONS),
            explode(',', $request->query('sections') ?: 'laporan')
        ));
        if (! $keys) {
            return response()->json(['message' => 'Pilih minimal satu jenis data.', 'errors' => ['sections' => ['Pilih minimal satu jenis data.']]], 422);
        }

        $sections = $this->report->sections($request->user(), $filters, $keys);
        if ($request->query('format') === 'pdf') {
            $n = array_sum(array_map(fn ($s) => count($s['rows']), $sections));
            if ($n > self::PDF_MAX_ROWS) {
                $msg = "Data terlalu banyak untuk PDF ($n baris, maks. ".self::PDF_MAX_ROWS.'). Persempit filter, atau pakai Excel / CSV.';

                return response()->json(['message' => $msg, 'errors' => ['format' => [$msg]]], 422);
            }
            set_time_limit(120);
        }
        $name = 'laporan-fasilitator-'.now()->format('Ymd-His');

        return match ($request->query('format')) {
            'xlsx' => Excel::download(new FacilitatorReportExport($sections), "$name.xlsx"),
            'pdf' => Pdf::loadView('reports.facilitator-pdf', [
                'sections' => $sections, 'mentor' => $request->user()->name, 'periode' => $this->report->periodLabel($filters),
            ])->setPaper('a4', 'landscape')->download("$name.pdf"),
            default => $this->csv("$name.csv", $sections),
        };
    }

    private function csv(string $name, array $sections)
    {
        if (count($sections) === 1) {
            return CsvExport::download($name, $sections[0]['header'], $sections[0]['rows']);
        }
        // Several tables in one file: a title row before each table
        $rows = [];
        foreach ($sections as $i => $s) {
            if ($i) {
                array_push($rows, [], [$s['title']]);
            }
            array_push($rows, $s['header'], ...$s['rows']);
        }

        return CsvExport::download($name, [$sections[0]['title']], $rows);
    }

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'course_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => array_merge(['nullable', 'date_format:Y-m-d'], $request->filled('from') ? ['after_or_equal:from'] : []),
            'status' => ['nullable', 'in:selesai,belum,terjadwal'],
        ], ['to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.']);
        if (! empty($data['course_id'])) {
            $this->ownCourse($request, (int) $data['course_id']);
        }

        return $data;
    }
}
