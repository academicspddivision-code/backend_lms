<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Models\Activity;
use App\Models\Jenjang;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Data Kegiatan (activities). Participants are managed by AdminActionController. */
class KegiatanResource extends Resource
{
    protected string $model = Activity::class;

    protected array $search = ['nama_kegiatan', 'lokasi', 'deskripsi'];

    protected array $with = ['jenjang:id,nama_jenjang'];

    protected string $orderBy = 'waktu_mulai';

    protected array $labels = [
        'nama_kegiatan' => 'Nama kegiatan', 'deskripsi' => 'Deskripsi', 'jenjang_id' => 'Jenjang', 'waktu_mulai' => 'Waktu mulai',
        'waktu_akhir' => 'Waktu selesai', 'jumlah_peserta' => 'Kuota peserta', 'status' => 'Status', 'lokasi' => 'Lokasi',
    ];

    public function query(Request $request): Builder
    {
        // activities has deleted_at but the model has no SoftDeletes: hide rows marked deleted elsewhere.
        return parent::query($request)->whereNull('activities.deleted_at')->withCount(['users', 'attendances']);
    }

    protected function filter(Builder $q, Request $request): void
    {
        foreach (['status', 'jenjang_id'] as $f) {
            if ($request->filled($f)) {
                $q->where($f, $request->input($f));
            }
        }
    }

    public function row(Model $a): array
    {
        return [
            'id' => $a->id,
            'nama_kegiatan' => $a->nama_kegiatan,
            'deskripsi' => $a->deskripsi,
            'jenjang_id' => $a->jenjang_id,
            'jenjang' => $a->jenjang?->nama_jenjang,
            'waktu_mulai' => $this->ymdhm($a->waktu_mulai),
            'waktu_akhir' => $this->ymdhm($a->waktu_akhir),
            'jadwal' => $this->date($a->waktu_mulai, 'd M Y H:i').' – '.$this->date($a->waktu_akhir, 'd M Y H:i'),
            'lokasi' => $a->lokasi,
            'jumlah_peserta' => $a->jumlah_peserta,
            'status' => $a->status,
            'peserta' => $a->users_count ?? $a->users()->count(),
            'absensi' => $a->attendances_count ?? $a->attendances()->count(),
        ];
    }

    public function rules(?Model $m): array
    {
        return [
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'jenjang_id' => ['required', 'integer', 'exists:jenjang,id'],
            'waktu_mulai' => ['required', 'date'],
            'waktu_akhir' => ['required', 'date', 'after_or_equal:waktu_mulai'],
            'jumlah_peserta' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
            'lokasi' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function deleteBlocker(Model $a): ?string
    {
        $p = $a->users()->count();
        $att = $a->attendances()->count();

        return ($p || $att) ? "Kegiatan masih punya {$p} peserta dan {$att} data absensi. Hapus peserta terlebih dulu, atau ubah status menjadi Nonaktif." : null;
    }

    public function meta(): array
    {
        return ['jenjang' => self::options(Jenjang::orderBy('id')->get(['id', 'nama_jenjang']), 'nama_jenjang')];
    }
}
