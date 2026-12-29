<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Admin\EraportBatchController;
use App\Http\Controllers\Controller;
use App\Models\EraportBatch;
use App\Models\EraportEntry;
use App\Models\Sekolah;
use App\Models\User;
use App\Support\CsvExport;
use App\Support\TabelImpor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Admin: fill the rapor of a batch from CSV/Excel. Every row is checked against the master data
 * (Data Pengguna and Data SD) before anything is saved. A rapor that exists as PDF is attached per student.
 */
class RaporImportController extends Controller
{
    /** Field => header variants after TabelImpor::kunci() */
    private const KOLOM = [
        'id' => ['idpeserta', 'id', 'idsiswa'], 'nis' => ['nis', 'nomorinduk', 'nomorinduksiswa'], 'nama' => ['nama', 'namasiswa', 'namapeserta'],
        'npsn' => ['npsn'], 'sekolah' => ['sekolah', 'namasekolah', 'sd', 'namasd'], 'jenjang' => ['jenjang'], 'kelas' => ['kelas'], 'semester' => ['semester'],
        'avg_project_score' => ['nilaiproject', 'nilaiproyek', 'project'], 'logic_score' => ['nilailogika', 'logika'], 'creativity_score' => ['nilaikreativitas', 'kreativitas'],
        'hadir_count' => ['hadir'], 'sakit_count' => ['sakit'], 'izin_count' => ['izin'], 'alpha_count' => ['alfa', 'alpha'], 'mentor_note' => ['catatan', 'catatanakhir', 'catatanmentor'],
    ];

    private const JUDUL = ['ID Peserta', 'NIS', 'Nama', 'NPSN', 'Sekolah', 'Jenjang', 'Kelas', 'Semester', 'Nilai Project', 'Nilai Logika', 'Nilai Kreativitas', 'Hadir', 'Sakit', 'Izin', 'Alfa', 'Catatan'];

    private const SKOR = ['avg_project_score' => 'Nilai Project', 'logic_score' => 'Nilai Logika', 'creativity_score' => 'Nilai Kreativitas'];

    private const ABSEN = ['hadir_count' => 'Hadir', 'sakit_count' => 'Sakit', 'izin_count' => 'Izin', 'alpha_count' => 'Alfa'];

    private function batch(int $id, bool $ubah = true): EraportBatch
    {
        $b = EraportBatch::with('course')->findOrFail($id);
        abort_if($ubah && $b->status === EraportBatch::STATUS_PUBLISHED, 423, 'Rapor sudah terbit. Buka kembali batch dulu jika ingin merevisi.');

        return $b;
    }

    /** Entries of the batch with the student's school data; new participants get their entry first. */
    private function entri(EraportBatch $b): Collection
    {
        if ($b->status !== EraportBatch::STATUS_PUBLISHED) {
            app(EraportBatchController::class)->siapkanEntri($b);
        }

        return EraportEntry::with(['student' => fn ($q) => $q->select('id', 'name', 'nis', 'sekolah_id', 'jenjang_id', 'kelas_id')->with(['sekolah:id,nama_sekolah,npsn', 'jenjang:id,nama_jenjang', 'kelas:id,nama'])])
            ->where('batch_id', $b->id)->get()->filter(fn ($e) => $e->student)->sortBy(fn ($e) => mb_strtolower($e->student->name))->values();
    }

    /** GET /admin/eraport/batch/{id}/impor/contoh : CSV template already filled with the participants */
    public function contoh(int $id)
    {
        $b = $this->batch($id, false);

        return CsvExport::download('impor-rapor-'.Str::slug(($b->course?->nama_kelas ?? $id).'-'.$b->semester_label).'.csv', self::JUDUL,
            $this->entri($b)->map(fn ($e) => [
                $e->user_id, $e->student->nis, $e->student->name, $e->student->sekolah?->npsn, $e->student->sekolah?->nama_sekolah,
                $e->student->jenjang?->nama_jenjang, $e->student->kelas?->nama, $b->semester_label,
                $e->avg_project_score, $e->logic_score, $e->creativity_score, $e->hadir_count, $e->sakit_count, $e->izin_count, $e->alpha_count, $e->mentor_note,
            ]));
    }

    /** POST /admin/eraport/batch/{id}/impor (multipart: file, simpan=0|1, lewati=0|1) : simpan=0 only checks */
    public function impor(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'extensions:csv,txt,xlsx,xls'], 'simpan' => ['nullable', 'boolean'], 'lewati' => ['nullable', 'boolean'],
        ], ['file.required' => 'Pilih file terlebih dahulu.', 'file.max' => 'File maksimal 5 MB.',
            'file.extensions' => 'Gunakan file .csv atau .xlsx. Rapor berbentuk PDF dilampirkan lewat tombol Lampiran pada baris siswa.']);
        $b = $this->batch($id);
        $rows = TabelImpor::bernama(TabelImpor::file($request->file('file')), self::KOLOM);
        $rows || TabelImpor::gagal('File tidak berisi data.');
        $kolom = array_keys(reset($rows));
        array_intersect($kolom, ['id', 'nis', 'nama']) || TabelImpor::gagal('Kolom "ID Peserta", "NIS" atau "Nama" tidak ditemukan. Gunakan template yang disediakan.');
        array_intersect($kolom, [...array_keys(self::SKOR), ...array_keys(self::ABSEN), 'mentor_note']) || TabelImpor::gagal('Tidak ada kolom nilai, absensi atau catatan yang dikenali.');

        $hasil = $this->periksa($b, $rows);
        $salah = $hasil->filter(fn ($r) => $r['error'])->count();
        $siap = $hasil->filter(fn ($r) => ! $r['error']);
        $json = ['baris' => $hasil->map(fn ($r) => array_diff_key($r, ['entry' => 1, 'nis' => 1, 'npsn' => 1]))->values(), 'siap' => $siap->count(), 'salah' => $salah, 'tersimpan' => 0];
        if (! $request->boolean('simpan')) {
            return response()->json($json);
        }
        if ($salah && ! $request->boolean('lewati')) {
            return response()->json(['message' => "{$salah} baris bermasalah. Perbaiki file atau pilih lewati baris bermasalah."] + $json, 422);
        }
        if ($siap->isEmpty()) {
            return response()->json(['message' => 'Tidak ada baris yang bisa disimpan.'] + $json, 422);
        }
        DB::transaction(function () use ($siap, $b) {
            // A publish that happens at this moment must not get half of the import
            abort_if(EraportBatch::lockForUpdate()->find($b->id)?->status === EraportBatch::STATUS_PUBLISHED, 423, 'Rapor sudah terbit.');
            foreach ($siap as $r) {
                $r['entry']->update($r['data']);
                if ($r['nis']) {
                    User::whereKey($r['entry']->user_id)->update(['nis' => $r['nis']]);
                }
                if ($r['npsn']) {
                    Sekolah::whereKey($r['entry']->student->sekolah_id)->whereNull('npsn')->update(['npsn' => $r['npsn']]);
                }
            }
        });

        return response()->json(['ok' => true, 'message' => "Rapor {$siap->count()} siswa tersimpan.".($salah ? " {$salah} baris dilewati." : ''), 'tersimpan' => $siap->count()] + $json);
    }

    private function periksa(EraportBatch $b, array $rows): Collection
    {
        $entri = $this->entri($b);
        $k = fn ($s) => TabelImpor::kunci((string) $s);
        $per = ['id' => $entri->keyBy('user_id'), 'nis' => $entri->filter(fn ($e) => $e->student->nis)->groupBy(fn ($e) => $e->student->nis), 'nama' => $entri->groupBy(fn ($e) => $k($e->student->name))];
        // A NIS is unique within one school only
        $nisLain = User::whereIn('nis', collect($rows)->pluck('nis')->filter()->unique())->get(['sekolah_id', 'nis'])->keyBy(fn ($u) => $u->sekolah_id.'|'.$u->nis);
        $npsnLain = Sekolah::whereIn('npsn', collect($rows)->pluck('npsn')->filter()->unique())->pluck('id', 'npsn');
        $dipakai = [];
        $nisBaru = [];

        return collect($rows)->map(function ($r, $baris) use ($per, $k, $b, $nisLain, $npsnLain, &$dipakai, &$nisBaru) {
            $error = [];
            $info = [];
            $v = fn ($f) => trim((string) ($r[$f] ?? ''));
            $e = null;
            // Most exact key first; a filled ID or NIS that is unknown is an error, never a guess by name
            if ($v('id') !== '') {
                $e = $per['id'][$v('id')] ?? null;
                $e || $error[] = "ID Peserta {$v('id')} tidak terdaftar aktif di kursus ini.";
            } elseif ($v('nis') !== '' && isset($per['nis'][$v('nis')])) {
                $sama = $per['nis'][$v('nis')];
                $e = $sama->count() === 1 ? $sama->first() : null;
                $e || $error[] = "Ada {$sama->count()} peserta dengan NIS {$v('nis')}. Isi kolom ID Peserta.";
            } elseif ($v('nama') !== '') {
                $sama = $per['nama'][$k($v('nama'))] ?? collect();
                $e = $sama->count() === 1 ? $sama->first() : null;
                $e || $error[] = $sama->count() > 1 ? "Ada {$sama->count()} peserta bernama \"{$v('nama')}\". Isi kolom ID Peserta." : "\"{$v('nama')}\" bukan peserta aktif kursus ini.";
            } else {
                $error[] = 'ID Peserta, NIS atau Nama wajib diisi.';
            }

            $isiNis = $isiNpsn = null;
            if ($e) {
                $s = $e->student;
                isset($dipakai[$e->id]) ? $error[] = "Siswa yang sama sudah ada di baris {$dipakai[$e->id]}." : $dipakai[$e->id] = $baris;
                if ($v('nama') !== '' && $k($v('nama')) !== $k($s->name)) {
                    $error[] = "Nama tidak cocok, di sistem: {$s->name}.";
                }
                if (($nis = $v('nis')) !== '' && $nis !== (string) $s->nis) {
                    if ($s->nis) {
                        $error[] = "NIS tidak cocok, di sistem: {$s->nis}.";
                    } elseif (! preg_match('/^[A-Za-z0-9.\/-]{1,30}$/', $nis)) {
                        $error[] = 'NIS tidak valid.';
                    } elseif (isset($nisLain[$s->sekolah_id.'|'.$nis]) || isset($nisBaru[$s->sekolah_id.'|'.$nis])) {
                        $error[] = "NIS {$nis} sudah dipakai siswa lain di sekolah yang sama.";
                    } else {
                        $nisBaru[$s->sekolah_id.'|'.$nis] = true;
                        $isiNis = $nis;
                        $info[] = 'NIS akan dilengkapi.';
                    }
                }
                $sd = $s->sekolah;
                if (! $sd && ($v('sekolah') !== '' || $v('npsn') !== '')) {
                    $error[] = 'Siswa belum punya sekolah di Data Pengguna. Lengkapi dulu atau kosongkan kolom sekolah.';
                }
                if ($sd && $v('sekolah') !== '' && $k($v('sekolah')) !== $k($sd->nama_sekolah)) {
                    $error[] = "Sekolah tidak cocok dengan Data SD: {$sd->nama_sekolah}.";
                }
                if ($sd && ($npsn = $v('npsn')) !== '' && $npsn !== (string) $sd->npsn) {
                    if ($sd->npsn) {
                        $error[] = "NPSN tidak cocok dengan Data SD: {$sd->npsn}.";
                    } elseif (! preg_match('/^\d{8}$/', $npsn)) {
                        $error[] = 'NPSN harus 8 angka.';
                    } elseif (isset($npsnLain[$npsn])) {
                        $error[] = "NPSN {$npsn} milik sekolah lain di Data SD.";
                    } elseif ($v('sekolah') !== '') {
                        $isiNpsn = $npsn;
                        $info[] = 'NPSN sekolah akan dilengkapi.';
                    }
                }
                foreach (['jenjang' => $s->jenjang?->nama_jenjang, 'kelas' => $s->kelas?->nama] as $f => $asli) {
                    if ($v($f) !== '' && $k($v($f)) !== $k($asli)) {
                        $asli ? $error[] = ucfirst($f)." tidak cocok, di sistem: {$asli}." : $info[] = ucfirst($f).' siswa di Data Pengguna masih kosong.';
                    }
                }
                if ($v('semester') !== '' && $k($v('semester')) !== $k($b->semester_label)) {
                    $error[] = "Semester tidak cocok dengan batch: {$b->semester_label}.";
                }
            }

            $data = [];
            foreach (self::SKOR as $f => $label) {
                if (($x = str_replace(',', '.', $v($f))) === '') {
                    continue; // an empty cell leaves the value as it is
                }
                is_numeric($x) && $x >= 0 && $x <= 100 ? $data[$f] = round((float) $x, 2) : $error[] = "{$label} harus angka 0 sampai 100.";
            }
            foreach (self::ABSEN as $f => $label) {
                if (($x = $v($f)) !== '') {
                    ctype_digit($x) && (int) $x <= 1000 ? $data[$f] = (int) $x : $error[] = "{$label} harus angka bulat 0 sampai 1000.";
                }
            }
            if ($v('mentor_note') !== '') {
                mb_strlen($v('mentor_note')) <= 5000 ? $data['mentor_note'] = $v('mentor_note') : $error[] = 'Catatan maksimal 5000 karakter.';
            }
            foreach (['logic', 'creativity'] as $f) {
                if (isset($data["{$f}_score"]) && $e && (float) $e->{"{$f}_score"} !== $data["{$f}_score"]) {
                    $data["{$f}_predicate"] = EraportEntry::predikat($data["{$f}_score"]);
                }
            }
            $data || $error || $info[] = 'Tidak ada nilai yang diisi.';
            if ($e?->isLocked()) {
                $error[] = 'Rapor siswa ini terkunci.';
            }

            return ['no' => $baris, 'nama' => $e?->student->name ?? $v('nama'), 'data' => $data, 'error' => $error, 'info' => $info, 'entry' => $e, 'nis' => $isiNis, 'npsn' => $isiNpsn];
        });
    }

    // ---------------------------------------------------------------- PDF attachment

    private function satu(int $id, int $entry): EraportEntry
    {
        return EraportEntry::with('student:id,name')->where('batch_id', $id)->findOrFail($entry);
    }

    /** GET /admin/eraport/batch/{id}/entry/{entry}/lampiran */
    public function lampiran(int $id, int $entry)
    {
        $e = $this->satu($id, $entry);
        abort_unless($e->lampiran_path && Storage::disk('local')->exists($e->lampiran_path), 404, 'Lampiran tidak tersedia.');

        return Storage::disk('local')->download($e->lampiran_path, Str::slug('lampiran-rapor-'.$e->student?->name).'.pdf');
    }

    /** POST /admin/eraport/batch/{id}/entry/{entry}/lampiran (multipart: file PDF) */
    public function simpanLampiran(Request $request, int $id, int $entry): JsonResponse
    {
        $this->batch($id);
        $e = $this->satu($id, $entry);
        $f = $request->validate(['file' => ['required', 'file', 'max:10240', 'mimes:pdf']],
            ['file.required' => 'Pilih file PDF.', 'file.max' => 'PDF maksimal 10 MB.', 'file.mimes' => 'Lampiran harus berupa PDF.'])['file'];
        $lama = $e->lampiran_path;
        $path = $f->store("rapor-lampiran/{$id}", 'local');
        abort_unless($path, 500, 'File gagal disimpan di server.');
        $e->update(['lampiran_path' => $path, 'lampiran_nama' => Str::limit($f->getClientOriginalName(), 180, '')]);
        $lama && Storage::disk('local')->delete($lama);

        return response()->json(['ok' => true, 'message' => "Lampiran rapor {$e->student?->name} tersimpan.", 'lampiran' => $e->lampiran_nama]);
    }

    /** DELETE /admin/eraport/batch/{id}/entry/{entry}/lampiran */
    public function hapusLampiran(int $id, int $entry): JsonResponse
    {
        $this->batch($id);
        $e = $this->satu($id, $entry);
        $lama = $e->lampiran_path;
        $e->update(['lampiran_path' => null, 'lampiran_nama' => null]);
        $lama && Storage::disk('local')->delete($lama);

        return response()->json(['ok' => true, 'message' => 'Lampiran dihapus.']);
    }
}
