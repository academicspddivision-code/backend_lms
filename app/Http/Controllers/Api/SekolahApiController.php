<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\FormatsLms;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Eraport;
use App\Models\Meeting;
use App\Models\MentorNote;
use App\Models\SchoolDocument;
use App\Models\Score;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Sekolah (role_id 6, PIC sekolah) endpoints. Everything is scoped to
 * auth()->user()->sekolah_id, the same rule SekolahMiddleware enforces.
 */
class SekolahApiController extends Controller
{
    use FormatsLms;

    /** Same list as SchoolDocumentController@index */
    public const DOCUMENT_TYPES = [
        'ktp_kepsek' => 'KTP Kepala Sekolah',
        'ktp_tu' => 'KTP Tata Usaha',
        'sertifikat_akreditasi' => 'Sertifikat Akreditasi',
        'npwp' => 'NPWP Sekolah',
        'logo' => 'Logo Sekolah',
        'daftar_peserta' => 'Daftar Peserta Kursus (Excel)',
    ];

    /** The PIC's school; -1 (matches nothing) for an account not linked to a school yet. */
    private function sekolahId(Request $request): int
    {
        return (int) $request->user()->sekolah_id ?: -1;
    }

    /** Peserta (role 3) of this school. */
    private function pesertaQuery(int $sekolahId)
    {
        return User::where('role_id', 3)->where('sekolah_id', $sekolahId);
    }

    /** Courses of this school: courses.sekolah_id, or any course its peserta are enrolled in. */
    private function courses(int $sekolahId): Collection
    {
        $viaEnroll = Enrollment::whereIn('user_id', $this->pesertaQuery($sekolahId)->select('id'))->pluck('course_id');

        return Course::with(['mentor:id,name', 'kategori', 'jenjang', 'kelas', 'program'])
            ->where(fn ($q) => $q->where('sekolah_id', $sekolahId)->orWhereIn('id', $viaEnroll))
            ->orderByDesc('waktu_mulai')
            ->get();
    }

    /** GET /api/v1/sekolah/dashboard */
    public function dashboard(Request $request): JsonResponse
    {
        $sid = $this->sekolahId($request);
        $pesertaIds = $this->pesertaQuery($sid)->pluck('id');

        $att = Attendance::whereIn('user_id', $pesertaIds)
            ->selectRaw("SUM(status='Hadir') h, COUNT(*) t")->first();
        $avg = Score::whereIn('peserta_id', $pesertaIds)->avg('total_score');
        $aktif = Attendance::whereIn('user_id', $pesertaIds)
            ->where('tanggal', '>=', now()->subDays(30))->distinct()->count('user_id');

        $perUser = Attendance::whereIn('user_id', $pesertaIds)
            ->selectRaw("user_id, SUM(status='Hadir') h, COUNT(*) t")->groupBy('user_id')->get()->keyBy('user_id');
        $scorePerUser = Score::whereIn('peserta_id', $pesertaIds)
            ->selectRaw('peserta_id, AVG(total_score) a')->groupBy('peserta_id')->pluck('a', 'peserta_id');

        $top = User::whereIn('id', $scorePerUser->sortDesc()->keys()->take(5))->get(['id', 'name'])
            ->map(fn ($u) => [
                'id' => $u->id,
                'nama' => $u->name,
                'absensi' => $this->percent($perUser[$u->id]->h ?? 0, $perUser[$u->id]->t ?? 0),
                'nilai' => round((float) $scorePerUser[$u->id], 1),
            ])->sortByDesc('nilai')->values();

        // Attendance trend for the last 6 months
        $trend = Attendance::whereIn('user_id', $pesertaIds)
            ->where('tanggal', '>=', now()->subMonths(5)->startOfMonth())
            ->selectRaw("DATE_FORMAT(tanggal,'%Y-%m') m, SUM(status='Hadir') h, COUNT(*) t")
            ->groupBy('m')->orderBy('m')->get()
            ->map(fn ($r) => [
                'bulan' => Carbon::createFromFormat('Y-m', $r->m)->locale('id')->translatedFormat('M'),
                'kehadiran' => $this->percent($r->h, $r->t),
            ]);

        // Average mentor score per month (same 6-month window)
        $nilaiTrend = Score::join('meetings', 'meetings.id', '=', 'scores.meeting_id')
            ->whereIn('scores.peserta_id', $pesertaIds)
            ->whereNotNull('meetings.tanggal_pelaksanaan')
            ->where('meetings.tanggal_pelaksanaan', '>=', now()->subMonths(5)->startOfMonth())
            ->selectRaw("DATE_FORMAT(meetings.tanggal_pelaksanaan,'%Y-%m') m, AVG(scores.total_score) a")
            ->groupBy('m')->orderBy('m')->get()
            ->map(fn ($r) => [
                'bulan' => Carbon::createFromFormat('Y-m', $r->m)->locale('id')->translatedFormat('M'),
                'nilai' => round((float) $r->a, 1),
            ]);

        // Latest mentor notes of this school's courses
        $courseIds = $this->courses($sid)->pluck('id');
        $catatan = MentorNote::join('meetings', 'meetings.id', '=', 'mentor_notes.meeting_id')
            ->join('courses', 'courses.id', '=', 'meetings.course_id')
            ->whereIn('meetings.course_id', $courseIds)
            ->orderByDesc('mentor_notes.updated_at')->limit(5)
            ->get(['mentor_notes.*', 'meetings.pertemuan', 'meetings.judul as meeting_judul', 'meetings.tanggal_pelaksanaan', 'courses.nama_kelas'])
            ->map(fn ($n) => [
                'id' => $n->id,
                'kursus' => $n->nama_kelas,
                'judul' => 'Pertemuan '.$n->pertemuan.($n->meeting_judul ? ' — '.$n->meeting_judul : ''),
                'tanggal' => $this->tgl($n->tanggal_pelaksanaan ?? $n->created_at, 'd M Y'),
                'ringkasan' => collect(['Project' => $n->project, 'Sikap' => $n->sikap_siswa, 'Hambatan' => $n->hambatan, 'Solusi' => $n->solusi])
                    ->filter()->map(fn ($v, $k) => "{$k}: ".mb_strimwidth(strip_tags((string) $v), 0, 80, '…'))->implode(' • '),
                'materi' => $n->materi,
            ]);

        return response()->json([
            'sekolah' => $request->user()->sekolah?->nama_sekolah,
            'terhubung' => $sid > 0,
            'nilaiTrend' => $nilaiTrend,
            'catatanMentor' => $catatan,
            'kpi' => [
                'totalPeserta' => $pesertaIds->count(),
                'pesertaAktif' => $aktif,
                'rataNilai' => $avg ? round($avg, 1) : 0,
                'kehadiran' => $this->percent($att->h ?? 0, $att->t ?? 0),
                'totalKursus' => $this->courses($sid)->count(),
            ],
            'topPeserta' => $top,
            'trend' => $trend,
        ]);
    }

    /** GET /api/v1/sekolah/peserta  (DaftarPeserta) */
    public function peserta(Request $request): JsonResponse
    {
        $rows = $this->pesertaQuery($this->sekolahId($request))
            ->with(['kelas:id,nama', 'jenjang:id,nama_jenjang'])
            ->orderBy('name')->get();

        return response()->json($rows->map(fn (User $u) => [
            'id' => $u->id,
            'nama' => $u->name,
            'email' => $u->email_is_placeholder ? '-' : $u->email,
            'noHp' => $u->no_telepon ?? '-',
            'alamat' => $u->alamat_tempat_tinggal ?? '-',
            'kelas' => trim(($u->jenjang?->nama_jenjang ?? '').' '.($u->kelas?->nama ?? '')) ?: '-',
            'tanggalDaftar' => $this->tgl($u->created_at, 'd M Y'),
            'initial' => $this->initials($u->name),
            'color' => $this->colorFor($u->id),
        ])->values());
    }

    /** GET /api/v1/sekolah/dokumen  (DokumenSekolah) */
    public function dokumen(Request $request): JsonResponse
    {
        $docs = SchoolDocument::where('sekolah_id', $this->sekolahId($request))->latest()->get();
        $uploaders = User::whereIn('id', $docs->pluck('uploaded_by_user_id')->filter())->pluck('name', 'id');

        return response()->json([
            'types' => self::DOCUMENT_TYPES,
            'documents' => $docs->map(fn ($d) => [
                'id' => $d->id,
                'type' => $d->document_type,
                'jenis' => self::DOCUMENT_TYPES[$d->document_type] ?? $d->document_type,
                'namaFile' => $d->file_name,
                'ukuran' => $this->humanSize($d->file_size),
                'tanggal' => $this->tgl($d->updated_at, 'd M Y'),
                'oleh' => $uploaders[$d->uploaded_by_user_id] ?? '-',
                'downloadUrl' => url("/api/v1/sekolah/dokumen/{$d->id}/download"),
            ])->values(),
        ]);
    }

    /** POST /api/v1/sekolah/dokumen  (same rules as SchoolDocumentController@store) */
    public function uploadDokumen(Request $request): JsonResponse
    {
        $sid = $this->sekolahId($request);
        $data = $request->validate([
            'document_type' => ['required', 'string', Rule::in(array_keys(self::DOCUMENT_TYPES))],
            'document_file' => 'required|file|max:5000|mimes:pdf,jpeg,png,jpg,xlsx,xls',
        ]);

        $type = $data['document_type'];
        $file = $request->file('document_file');
        $name = $type === 'daftar_peserta'
            ? 'daftar_peserta_'.time().'.'.$file->extension()
            : $type.'.'.$file->extension();
        $path = Storage::disk('public')->putFileAs('school_documents/'.$sid, $file, $name);

        $attrs = [
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'uploaded_by_user_id' => $request->user()->id,
        ];

        $existing = $type === 'daftar_peserta' ? null
            : SchoolDocument::where('sekolah_id', $sid)->where('document_type', $type)->first();

        if ($existing) {
            if ($existing->file_path !== $path) {
                Storage::disk('public')->delete($existing->file_path);
            }
            $existing->update($attrs);
        } else {
            SchoolDocument::create($attrs + ['sekolah_id' => $sid, 'document_type' => $type]);
        }

        return $this->dokumen($request);
    }

    /** DELETE /api/v1/sekolah/dokumen/{document} */
    public function hapusDokumen(Request $request, SchoolDocument $document): JsonResponse
    {
        abort_unless((int) $document->sekolah_id === $this->sekolahId($request), 403);
        Storage::disk('public')->delete($document->file_path);
        $document->delete();

        return $this->dokumen($request);
    }

    /** GET /api/v1/sekolah/dokumen/{document}/download */
    public function downloadDokumen(Request $request, SchoolDocument $document)
    {
        abort_unless((int) $document->sekolah_id === $this->sekolahId($request), 403);
        abort_unless(Storage::disk('public')->exists($document->file_path), 404, 'File tidak ditemukan.');

        return Storage::disk('public')->download($document->file_path, $document->file_name);
    }

    private function courseBase(Course $c): array
    {
        return [
            'id' => $c->id,
            'namaKelas' => $c->nama_kelas,
            'kodeUnik' => $c->kode_unik,
            'mentor' => $c->mentor?->name ?? '-',
            'kategori' => $c->kategori?->nama_kategori ?? '-',
            'jenjang' => $c->jenjang?->nama_jenjang ?? '-',
            'kelasSekolah' => $c->kelas?->nama ?? '-',
            'program' => $c->program?->nama_program ?? '-',
            'level' => $c->level ?? '-',
            'status' => strtoupper($c->status ?? '-'),
            'periode' => ($c->waktu_mulai ? Carbon::parse($c->waktu_mulai)->format('d/m/Y') : '-').' - '
                .($c->waktu_akhir ? Carbon::parse($c->waktu_akhir)->format('d/m/Y') : '-'),
            'deskripsi' => strip_tags((string) $c->deskripsi),
        ];
    }

    /** GET /api/v1/sekolah/laporan-nilai */
    public function laporanNilai(Request $request): JsonResponse
    {
        $sid = $this->sekolahId($request);
        $pesertaIds = $this->pesertaQuery($sid)->pluck('id');
        $courses = $this->courses($sid);

        $out = $courses->map(function (Course $c) use ($pesertaIds, $sid) {
            $meetings = Meeting::where('course_id', $c->id)->orderBy('pertemuan')->get(['id', 'pertemuan', 'judul']);
            $scores = Score::whereIn('meeting_id', $meetings->pluck('id'))->whereIn('peserta_id', $pesertaIds)->get();
            $studentIds = Enrollment::where('course_id', $c->id)->whereIn('user_id', $pesertaIds)->pluck('user_id');
            $students = User::with('kelas:id,nama')->whereIn('id', $studentIds)->orderBy('name')->get();

            $avg = fn ($rows, $col) => $rows->count() ? round($rows->avg($col), 1) : 0;
            $byUser = $scores->groupBy('peserta_id');

            $tabel = $students->values()->map(fn ($u, $i) => [
                'no' => $i + 1,
                'nama' => $u->name,
                'kelas' => $u->kelas?->nama ?? '-',
                'p1' => [
                    'c' => $avg($byUser[$u->id] ?? collect(), 'creativity_score'),
                    'p' => $avg($byUser[$u->id] ?? collect(), 'program_score'),
                    'd' => $avg($byUser[$u->id] ?? collect(), 'design_score'),
                    't' => $avg($byUser[$u->id] ?? collect(), 'total_score'),
                ],
                'pertemuan' => ($byUser[$u->id] ?? collect())->keyBy('meeting_id')->map(fn ($s) => [
                    'c' => (float) $s->creativity_score, 'p' => (float) $s->program_score,
                    'd' => (float) $s->design_score, 't' => (float) $s->total_score,
                ]),
            ]);

            $byMeeting = $scores->groupBy('meeting_id');
            $chart = [];
            foreach (['total' => 'total_score', 'creativity' => 'creativity_score', 'program' => 'program_score', 'design' => 'design_score'] as $k => $col) {
                $chart[$k] = $meetings->map(fn ($m) => $avg($byMeeting[$m->id] ?? collect(), $col))->values();
            }

            $possible = $students->count() * max($meetings->count(), 1);

            // Existing Blade exports (Sekolah\ReportController) only accept courses.sekolah_id = this school.
            $ownCourse = (int) $c->sekolah_id === $sid;

            return $this->courseBase($c) + [
                'exportPdfUrl' => $ownCourse ? route('sekolah.reports.nilai.export-pdf', $c->id, false) : null,
                'exportExcelUrl' => $ownCourse ? route('sekolah.reports.nilai.export', $c->id, false) : null,
                'rataRata' => number_format($avg($scores, 'total_score'), 1),
                'ringkasan' => [
                    'jumlahSiswa' => $students->count(),
                    'rataRataKelas' => number_format($avg($scores, 'total_score'), 1),
                    'progresPengisian' => $this->percent($scores->count(), $possible).'%',
                ],
                'kriteria' => [
                    ['id' => 'total', 'nama' => 'Total', 'color' => 'bg-slate-900'],
                    ['id' => 'creativity', 'nama' => 'Creativity', 'color' => 'bg-[#7B61FF]'],
                    ['id' => 'program', 'nama' => 'Program', 'color' => 'bg-[#00BCD4]'],
                    ['id' => 'design', 'nama' => 'Design', 'color' => 'bg-rose-500'],
                ],
                'pertemuan' => $meetings->map(fn ($m) => ['id' => $m->id, 'no' => $m->pertemuan, 'judul' => $m->judul])->values(),
                'chart' => $chart,
                'tabelSiswa' => $tabel,
            ];
        })->values();

        return response()->json($out);
    }

    /** GET /api/v1/sekolah/laporan-absensi */
    public function laporanAbsensi(Request $request): JsonResponse
    {
        $sid = $this->sekolahId($request);
        $users = $this->pesertaQuery($sid)->orderBy('name')->get(['id', 'name', 'email', 'email_is_placeholder']);

        $att = Attendance::with(['course:id,nama_kelas', 'meeting:id,judul,pertemuan', 'activity:id,nama_kegiatan'])
            ->whereIn('user_id', $users->pluck('id'))
            ->orderByDesc('tanggal')->get()->groupBy('user_id');

        $label = fn ($s) => match ($s) {
            'Hadir' => 'HADIR', 'Izin' => 'IZIN', 'Sakit' => 'SAKIT', default => 'ALFA',
        };

        return response()->json($users->map(function ($u) use ($att, $label) {
            $rows = $att[$u->id] ?? collect();
            $last = $rows->first();
            $c = $rows->groupBy(fn ($a) => $this->attendanceKey($a->status))->map->count();

            return [
                'id' => $u->id,
                'nama' => $u->name,
                'email' => $u->email_is_placeholder ? '-' : $u->email,
                'inisial' => $this->initials($u->name),
                'role' => 'PESERTA',
                'kursus' => $last?->course?->nama_kelas ?? $last?->activity?->nama_kegiatan ?? '-',
                'status' => $last ? $label($last->status) : '-',
                'tanggal' => $last ? $this->tgl($last->tanggal, 'd M Y') : '-',
                'hari' => $last ? $this->tgl($last->tanggal, 'l') : '-',
                'color' => $this->colorFor($u->id),
                'statistik' => [
                    'hadir' => $c['hadir'] ?? 0, 'izin' => $c['izin'] ?? 0, 'sakit' => $c['sakit'] ?? 0,
                    'alfa' => $c['alfa'] ?? 0, 'total' => $rows->count(),
                ],
                'riwayat' => $rows->take(30)->map(fn ($a) => [
                    'tgl' => $this->tgl($a->tanggal, 'd M Y'),
                    'materi' => $a->meeting?->judul ?? $a->course?->nama_kelas ?? $a->activity?->nama_kegiatan ?? '-',
                    'status' => $label($a->status),
                ])->values(),
            ];
        })->values());
    }

    /** GET /api/v1/sekolah/laporan-mentor  (mentor_notes per course) */
    public function laporanMentor(Request $request): JsonResponse
    {
        $courses = $this->courses($this->sekolahId($request));

        return response()->json($courses->map(function (Course $c) {
            $meetings = Meeting::where('course_id', $c->id)->get(['id', 'pertemuan', 'judul', 'tanggal_pelaksanaan'])->keyBy('id');
            $notes = MentorNote::whereIn('meeting_id', $meetings->keys())->latest()->get();
            $mentor = $c->mentor?->name ?? '-';

            return [
                'id' => $c->id,
                'courseName' => $c->nama_kelas,
                'kategori' => $c->kategori?->nama_kategori ?? '-',
                'mentor' => $mentor,
                'inisialMentor' => $this->initials($mentor),
                'warnaMentor' => $this->colorFor($c->mentor_id ?? 0),
                'totalCatatan' => $notes->count(),
                'lastUpdate' => $notes->first() ? $notes->first()->updated_at->locale('id')->diffForHumans() : '-',
                'status' => strtoupper($c->status ?? '-'),
                'catatanHarian' => $notes->map(function ($n) use ($meetings) {
                    $m = $meetings[$n->meeting_id] ?? null;
                    $isi = collect([
                        'Materi' => $n->materi, 'Project' => $n->project, 'Sikap siswa' => $n->sikap_siswa,
                        'Hambatan' => $n->hambatan, 'Solusi' => $n->solusi, 'Masukan' => $n->masukan, 'Lain-lain' => $n->lain_lain,
                    ])->filter()->map(fn ($v, $k) => "{$k}: {$v}")->implode("\n");

                    return [
                        'id' => $n->id,
                        'tanggal' => $this->tgl($m?->tanggal_pelaksanaan ?? $n->created_at, 'd M Y'),
                        'topik' => $m ? 'Pertemuan '.$m->pertemuan.' — '.$m->judul : ($n->materi ?? '-'),
                        'isi' => $isi,
                        'detail' => [
                            'materi' => $n->materi, 'project' => $n->project, 'sikap_siswa' => $n->sikap_siswa,
                            'hambatan' => $n->hambatan, 'solusi' => $n->solusi, 'masukan' => $n->masukan, 'lain_lain' => $n->lain_lain,
                        ],
                        'status' => 'Telah Direview',
                        'lampiran' => 0,
                        'files' => [],
                    ];
                })->values(),
            ];
        })->values());
    }

    /** GET /api/v1/sekolah/silabus */
    public function silabus(Request $request): JsonResponse
    {
        $courses = $this->courses($this->sekolahId($request));

        return response()->json($courses->map(function (Course $c) {
            $meetings = Meeting::where('course_id', $c->id)->orderBy('pertemuan')->get(['pertemuan', 'judul', 'jam_mulai', 'jam_selesai']);

            return [
                'id' => $c->id,
                'namaKursus' => $c->nama_kelas,
                'kategori' => $c->kategori?->nama_kategori ?? '-',
                'jenjang' => trim(($c->jenjang?->nama_jenjang ?? '').' '.($c->kelas?->nama ?? '')) ?: '-',
                'periode' => $this->courseBase($c)['periode'],
                'status' => strtoupper($c->status ?? '-'),
                'silabus' => [
                    'tersedia' => (bool) $c->silabus_pdf,
                    'url' => $this->storageUrl($c->silabus_pdf),
                    'pesan' => $c->silabus_pdf ? 'Silabus tersedia' : 'Silabus belum diunggah oleh admin.',
                ],
                'rpp' => [
                    'tersedia' => (bool) $c->rpp_drive_link || $meetings->isNotEmpty(),
                    'url' => $c->rpp_drive_link,
                    'pertemuan' => $meetings->map(fn ($m) => [
                        'no' => $m->pertemuan,
                        'topik' => $m->judul,
                        'durasi' => $m->jam_mulai && $m->jam_selesai
                            ? Carbon::parse($m->jam_mulai)->diffInMinutes(Carbon::parse($m->jam_selesai)).' Menit'
                            : '-',
                    ])->values(),
                ],
            ];
        })->values());
    }

    /** GET /api/v1/sekolah/eraport  (published e-raports of this school's peserta) */
    public function eraport(Request $request): JsonResponse
    {
        $sid = $this->sekolahId($request);

        $raports = Eraport::with(['student.kelas', 'batch.course.program'])
            // Rapor published before sekolah_id was filled in follow the student's school
            ->where(fn ($q) => $q->where('sekolah_id', $sid)
                ->orWhere(fn ($w) => $w->whereNull('sekolah_id')->whereHas('student', fn ($s) => $s->where('sekolah_id', $sid))))
            ->where('status', 'PUBLISHED')
            ->latest('published_at')->get();

        $entries = \App\Models\EraportEntry::whereIn('batch_id', $raports->pluck('batch_id'))
            ->whereIn('user_id', $raports->pluck('user_id'))->get()
            ->keyBy(fn ($e) => $e->batch_id.'-'.$e->user_id);

        $sekolah = $request->user()->sekolah?->nama_sekolah;

        $rows = $raports->map(function (Eraport $r) use ($entries, $sekolah) {
            $e = $entries[$r->batch_id.'-'.$r->user_id] ?? null;
            // A rapor typed in by the admin may have a predicate without a score: average only what exists
            $rata = fn (...$v) => (int) round(collect($v)->filter(fn ($x) => $x !== null)->avg(fn ($x) => (float) $x) ?? 0);
            $teknis = $rata($e?->avg_project_score, $e?->logic_score);
            $soft = $rata($e?->creativity_score);
            $total = $e ? ($e->hadir_count + $e->izin_count + $e->sakit_count + $e->alpha_count) : 0;
            $kehadiran = $e ? $this->percent($e->hadir_count, $total) : 0;
            $status = fn ($v) => $v >= 90 ? 'Expert' : ($v >= 80 ? 'Profisien' : ($v >= 70 ? 'Kompeten' : 'Berkembang'));

            return [
                'id' => $r->report_number ?? ('RPT-'.$r->id),
                'eraportId' => $r->id,
                'name' => $r->student?->name ?? '-',
                'kelas' => trim(($r->student?->kelas?->nama ?? '').' • '.$sekolah, ' •'),
                'program' => $r->batch?->course?->nama_kelas ?? '-',
                'semester' => $r->batch?->semester_label ?? '-',
                'rataRata' => $e?->creativity_score === null ? $teknis : (int) round(($teknis + $soft) / 2),
                'peringkat' => 0,
                'avatar' => null,
                'initial' => $this->initials($r->student?->name),
                'downloadUrl' => $r->pdf_path ? $this->storageUrl($r->pdf_path) : null,
                'detail' => [
                    'teknis' => $teknis,
                    'softSkill' => $soft,
                    'kehadiran' => $kehadiran,
                    'kompetensi' => $e ? [
                        ['nama' => 'Logika & Pemrograman', 'nilai' => $e->logic_score === null ? null : (int) $e->logic_score, 'status' => $e->logic_predicate ?: $status($e->logic_score), 'color' => 'bg-indigo-500'],
                        ['nama' => 'Kreativitas', 'nilai' => $e->creativity_score === null ? null : (int) $e->creativity_score, 'status' => $e->creativity_predicate ?: $status($e->creativity_score), 'color' => 'bg-emerald-500'],
                        ['nama' => 'Rata-rata Project', 'nilai' => (int) $e->avg_project_score, 'status' => $status($e->avg_project_score), 'color' => 'bg-orange-500'],
                    ] : [],
                    'catatanMentor' => $e?->mentor_note,
                    'riwayat' => [[
                        'id' => $r->report_number, 'program' => $r->batch?->course?->nama_kelas,
                        'semester' => $r->batch?->semester_label, 'sertifikasi' => '-',
                    ]],
                    'achievements' => [],
                    'totalJam' => 0,
                    'totalSertifikat' => \App\Models\Certificate::berlaku()->where('user_id', $r->user_id)->count(),
                ],
            ];
        })->sortByDesc('rataRata')->values();

        // rank inside each program
        $rank = [];
        $rows = $rows->map(function ($row) use (&$rank) {
            $rank[$row['program']] = ($rank[$row['program']] ?? 0) + 1;
            $row['peringkat'] = $rank[$row['program']];

            return $row;
        });

        return response()->json($rows->values());
    }
}
