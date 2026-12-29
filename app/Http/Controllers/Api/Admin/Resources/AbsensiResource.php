<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Models\Attendance;
use App\Services\RekapAbsensiService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Data Absensi (read only) for the generic admin table; the queries are those of /admin/rekap-absensi. */
class AbsensiResource extends Resource
{
    protected string $model = Attendance::class;

    public bool $creatable = false;

    public bool $editable = false;

    public bool $deletable = false;

    public function __construct(private RekapAbsensiService $rekap) {}

    private function filters(Request $request): array
    {
        return $request->validate(RekapAbsensiService::rules(), [
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.', 'date_format' => 'Format tanggal tidak valid.', 'in' => 'Filter :attribute tidak valid.',
        ]);
    }

    public function query(Request $request): Builder
    {
        return $this->rekap->rows($this->filters($request));
    }

    public function row(Model $m): array
    {
        $r = $this->rekap->row($m);

        return [
            'id' => $r['id'], 'user_id' => $r['userId'], 'tanggal' => $this->date($r['tanggal']), 'waktu' => $r['checkIn'] ? $this->date($r['checkIn'], 'H:i') : null,
            'nama' => $r['nama'], 'peran' => $r['peran'] === 'mentor' ? 'Mentor' : 'Peserta', 'sekolah' => $r['sekolah'],
            'untuk' => $r['untuk'], 'jenis' => $r['jenis'], 'pertemuan' => $r['pertemuan'] ? 'Pertemuan '.$r['pertemuan'] : null,
            'status' => $r['status'], 'catatan' => $r['catatan'], 'dicatat_oleh' => $r['dicatatOleh'], 'foto_url' => $r['fotoUrl'],
        ];
    }

    public function meta(): array
    {
        return $this->rekap->options() + ['status' => array_map(fn ($s) => ['value' => $s, 'label' => $s], RekapAbsensiService::STATUSES)];
    }

    /** Counts of the rows the filter shows, not of the whole table. */
    public function summary(Request $request): ?array
    {
        $r = $this->rekap->ringkasan($this->filters($request));
        $sum = fn ($k) => $r['mentor'][$k] + $r['siswa'][$k];

        return ['Hadir' => $sum('hadir'), 'Izin' => $sum('izin'), 'Sakit' => $sum('sakit'), 'Tidak Hadir' => $sum('alfa')];
    }
}
