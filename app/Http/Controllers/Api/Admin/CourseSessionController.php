<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseSessionResource;
use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Lesson;
use App\Models\Meeting;
use App\Models\MentorNote;
use App\Models\Score;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Admin: detail kegiatan per pertemuan, /api/v1/admin/kursus/{course}/pertemuan. */
class CourseSessionController extends Controller
{
    private const DETAIL = ['tujuan', 'materi', 'kegiatan_khusus', 'durasi_menit', 'catatan_mentor', 'lampiran'];

    private const LABELS = [
        'pertemuan' => 'Nomor pertemuan', 'judul' => 'Judul', 'description' => 'Deskripsi',
        'tanggal_pelaksanaan' => 'Tanggal', 'jam_mulai' => 'Jam mulai', 'jam_selesai' => 'Jam selesai',
        'durasi_menit' => 'Durasi', 'lampiran.*.label' => 'Nama lampiran', 'lampiran.*.url' => 'Link lampiran',
        'jumlah' => 'Jumlah pertemuan', 'interval_hari' => 'Jarak hari', 'file' => 'File',
    ];

    private function messages(): array
    {
        return AdminResourceController::MESSAGES + [
            'date_format' => 'Format :attribute tidak valid (JJ:MM).',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'pertemuan.unique' => 'Nomor pertemuan sudah dipakai di kursus ini.',
            'lampiran.*.url.regex' => 'Link lampiran harus diawali http:// atau https://.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
            'file.mimes' => 'Jenis file tidak didukung.',
        ];
    }

    private function meeting(int $course, int $id): Meeting
    {
        return Meeting::with('session')->where('course_id', $course)->findOrFail($id);
    }

    public function index(int $course): JsonResponse
    {
        $c = Course::with(['mentor:id,name', 'mentor2:id,name', 'mentor3:id,name', 'sekolah:id,nama_sekolah'])->findOrFail($course);
        $meetings = Meeting::with('session')->where('course_id', $c->id)->orderBy('pertemuan')->orderBy('id')->get();

        $att = DB::table('attendances as a')->join('users as u', 'u.id', '=', 'a.user_id')
            ->whereIn('a.meeting_id', $meetings->pluck('id'))->whereNull('a.deleted_at')->whereIn('u.role_id', [2, 3])
            ->groupBy('a.meeting_id', 'u.role_id')
            ->selectRaw("a.meeting_id, u.role_id, COUNT(*) n, SUM(a.status='Hadir') hadir")
            ->get()->groupBy('meeting_id');

        return response()->json([
            'kursus' => [
                'id' => $c->id, 'nama' => $c->nama_kelas, 'kode' => $c->kode_unik,
                'mentor' => collect([$c->mentor?->name, $c->mentor2?->name, $c->mentor3?->name])->filter()->implode(', '),
                'sekolah' => $c->sekolah?->nama_sekolah,
                'mulai' => $c->waktu_mulai?->toDateString(),
                'siswa' => $c->enrollments()->where('status', 'aktif')->count(),
            ],
            'data' => $meetings->map(function ($m) use ($att) {
                $rows = $att[$m->id] ?? collect();
                $siswa = $rows->firstWhere('role_id', 3);
                $mentor = $rows->firstWhere('role_id', 2);

                return (new CourseSessionResource($m, true))->resolve() + [
                    'absenSiswa' => ['tercatat' => (int) ($siswa->n ?? 0), 'hadir' => (int) ($siswa->hadir ?? 0)],
                    'absenMentor' => ['tercatat' => (int) ($mentor->n ?? 0), 'hadir' => (int) ($mentor->hadir ?? 0)],
                ];
            })->values(),
        ]);
    }

    private function validated(Request $request, int $course, ?Meeting $m): array
    {
        return $request->validate([
            'pertemuan' => ['required', 'integer', 'min:1', 'max:999',
                Rule::unique('meetings', 'pertemuan')->where('course_id', $course)->ignore($m?->id)],
            'judul' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'tanggal_pelaksanaan' => ['required', 'date'],
            'jam_mulai' => ['nullable', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i', ...($request->filled('jam_mulai') ? ['after:jam_mulai'] : [])],
            'tujuan' => ['nullable', 'string', 'max:5000'],
            'materi' => ['nullable', 'string', 'max:10000'],
            'kegiatan_khusus' => ['nullable', 'string', 'max:10000'],
            'durasi_menit' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'catatan_mentor' => ['nullable', 'string', 'max:5000'],
            'lampiran' => ['nullable', 'array', 'max:20'],
            'lampiran.*.label' => ['required', 'string', 'max:150'],
            // Web links or files uploaded here; keeps javascript: and similar out of href
            'lampiran.*.url' => ['required', 'string', 'max:1000', 'regex:#^(https?://\S+|/storage/course_sessions/[\w.\-]+)$#i'],
        ], $this->messages(), self::LABELS);
    }

    private function save(Meeting $m, array $data, Request $request): Meeting
    {
        return DB::transaction(function () use ($m, $data, $request) {
            $old = $m->exists ? [$m->tanggal_pelaksanaan?->toDateString(), $m->jam_mulai?->format('H:i'), $m->jam_selesai?->format('H:i')] : null;
            $new = [Carbon::parse($data['tanggal_pelaksanaan'])->toDateString(), $data['jam_mulai'] ?? null, $data['jam_selesai'] ?? null];

            $m->fill(collect($data)->except(self::DETAIL)->all());
            if ($old && $old !== $new) {   // same history format as MeetingController@update
                $m->schedule_history = [...($m->schedule_history ?? []), [
                    'old_tanggal_pelaksanaan' => $old[0], 'old_jam_mulai' => $old[1], 'old_jam_selesai' => $old[2],
                    'new_tanggal_pelaksanaan' => $new[0], 'new_jam_mulai' => $new[1], 'new_jam_selesai' => $new[2],
                    'changed_by_user_id' => $request->user()->id, 'changed_by_user_name' => $request->user()->name,
                    'reason' => null, 'changed_at' => now()->toDateTimeString(),
                ]];
            }
            $m->save();

            $s = CourseSession::firstOrNew(['meeting_id' => $m->id]);
            $s->fill(collect($data)->only(self::DETAIL)->all());
            $s->created_by ??= $request->user()->id;
            $s->updated_by = $request->user()->id;
            $s->save();

            // lessons.pertemuan_ke repeats the number of the linked meeting
            Lesson::where('pertemuan_id', $m->id)->update(['pertemuan_ke' => $m->pertemuan]);

            return $m->fresh('session');
        });
    }

    public function store(Request $request, int $course): JsonResponse
    {
        Course::findOrFail($course);
        $m = $this->save(new Meeting(['course_id' => $course]), $this->validated($request, $course, null), $request);

        return response()->json(['ok' => true, 'message' => "Pertemuan {$m->pertemuan} ditambahkan.", 'row' => (new CourseSessionResource($m, true))->resolve()], 201);
    }

    public function update(Request $request, int $course, int $id): JsonResponse
    {
        $m = $this->meeting($course, $id);
        $m = $this->save($m, $this->validated($request, $course, $m), $request);

        return response()->json(['ok' => true, 'message' => "Pertemuan {$m->pertemuan} tersimpan.", 'row' => (new CourseSessionResource($m, true))->resolve()]);
    }

    /** Create several weekly (or every N days) meetings at once, numbered after the last one. */
    public function bulk(Request $request, int $course): JsonResponse
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1', 'max:50'],
            'tanggal_pelaksanaan' => ['required', 'date'],
            'interval_hari' => ['required', 'integer', 'min:1', 'max:60'],
            'jam_mulai' => ['nullable', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i', ...($request->filled('jam_mulai') ? ['after:jam_mulai'] : [])],
        ], $this->messages(), self::LABELS);

        DB::transaction(function () use ($course, $data) {
            Course::whereKey($course)->lockForUpdate()->firstOrFail();
            $no = (int) Meeting::where('course_id', $course)->max('pertemuan');
            $tgl = Carbon::parse($data['tanggal_pelaksanaan']);
            for ($i = 0; $i < $data['jumlah']; $i++) {
                $no++;
                Meeting::create([
                    'course_id' => $course, 'pertemuan' => $no, 'judul' => "Pertemuan {$no}",
                    'tanggal_pelaksanaan' => $tgl->copy()->addDays($i * $data['interval_hari'])->toDateString(),
                    'jam_mulai' => $data['jam_mulai'] ?? null, 'jam_selesai' => $data['jam_selesai'] ?? null,
                ]);
            }
        });

        return response()->json(['ok' => true, 'message' => "{$data['jumlah']} pertemuan dibuat."], 201);
    }

    /** PUT .../reorder {ids: [meeting ids in the new order]}: renumbers 1..n, dates stay with their meeting. */
    public function reorder(Request $request, int $course): JsonResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['integer', 'distinct']])['ids'];

        DB::transaction(function () use ($course, $ids) {
            Course::whereKey($course)->lockForUpdate()->firstOrFail();
            $existing = Meeting::where('course_id', $course)->pluck('id');
            abort_if($existing->diff($ids)->isNotEmpty() || count($ids) !== $existing->count(), 422,
                'Daftar pertemuan sudah berubah. Muat ulang halaman lalu urutkan lagi.');
            foreach (array_values($ids) as $i => $id) {
                Meeting::whereKey($id)->update(['pertemuan' => $i + 1]);
                Lesson::where('pertemuan_id', $id)->update(['pertemuan_ke' => $i + 1]);
            }
        });

        return response()->json(['ok' => true, 'message' => 'Urutan pertemuan tersimpan.']);
    }

    /** Refused when data hangs on the meeting: the foreign keys would cascade and delete it too. */
    public function destroy(int $course, int $id): JsonResponse
    {
        $m = $this->meeting($course, $id);
        $used = array_filter([
            'absensi' => Attendance::withTrashed()->where('meeting_id', $id)->count(),
            'nilai' => Score::withTrashed()->where('meeting_id', $id)->count(),
            'catatan mentor' => MentorNote::where('meeting_id', $id)->count(),
            'tugas' => Assignment::where('meeting_id', $id)->count(),
            'materi' => Lesson::where('pertemuan_id', $id)->count(),
        ]);
        if ($used) {
            $list = collect($used)->map(fn ($n, $k) => "{$n} {$k}")->implode(', ');

            return response()->json(['message' => "Pertemuan {$m->pertemuan} tidak bisa dihapus karena sudah punya {$list}."], 422);
        }
        $m->delete();

        return response()->json(['ok' => true, 'message' => "Pertemuan {$m->pertemuan} dihapus."]);
    }

    /** Upload one attachment; the returned url goes into the lampiran list of the form. */
    public function upload(Request $request): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,png,jpg,jpeg,webp']],
            $this->messages(), self::LABELS);
        $file = $request->file('file');
        $path = $file->store('course_sessions', 'public');

        return response()->json([
            'label' => mb_strimwidth($file->getClientOriginalName(), 0, 150),
            'url' => '/storage/'.$path,
        ], 201);
    }
}
