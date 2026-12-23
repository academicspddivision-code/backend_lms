<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Models\Activity;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Data Sertifikat: CertificateController rules (file_sertifikat is a link/path string). */
class SertifikatResource extends Resource
{
    protected string $model = Certificate::class;

    protected array $search = ['kode_sertifikat'];

    protected array $with = ['user:id,name', 'course:id,nama_kelas', 'activity:id,nama_kegiatan'];

    protected array $labels = [
        'user_id' => 'Peserta', 'course_id' => 'Kursus', 'activities_id' => 'Kegiatan', 'kode_sertifikat' => 'Kode sertifikat',
        'file_sertifikat' => 'File / link sertifikat', 'tanggal_terbit' => 'Tanggal terbit', 'status' => 'Status',
    ];

    /** Only hand-made certificates; the ones issued by the system live in SertifikatAdminController. */
    protected function filter(Builder $q, Request $request): void
    {
        $q->where('certificates.sumber', 'manual');
        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }
        if ($request->filled('tipe')) {
            $request->tipe === 'kegiatan' ? $q->whereNotNull('activities_id') : $q->whereNotNull('course_id');
        }
    }

    protected function applySearch(Builder $q, string $term): void
    {
        $q->where(fn ($w) => $w->where('certificates.kode_sertifikat', 'like', "%{$term}%")
            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")));
    }

    public function row(Model $c): array
    {
        $file = (string) $c->file_sertifikat;

        return [
            'id' => $c->id,
            'user_id' => $c->user_id,
            'user_label' => $c->user?->name,
            'peserta' => $c->user?->name,
            'course_id' => $c->course_id,
            'activities_id' => $c->activities_id,
            'untuk' => $c->course?->nama_kelas ?? $c->activity?->nama_kegiatan,
            'tipe' => $c->activities_id ? 'Kegiatan' : 'Kursus',
            'kode_sertifikat' => $c->kode_sertifikat,
            'file_sertifikat' => $file,
            'file_url' => $file === '' ? null : (preg_match('#^https?://#i', $file) ? $file : Storage::disk('public')->url($file)),
            'tanggal_terbit' => $this->ymd($c->tanggal_terbit),
            'terbit' => $this->date($c->tanggal_terbit),
            'status' => $c->revoked_at ? 'Dicabut' : $c->status,
        ];
    }

    public function rules(?Model $m): array
    {
        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role_id', 3)],
            'course_id' => ['nullable', 'required_without:activities_id', 'integer', 'exists:courses,id'],
            'activities_id' => ['nullable', 'integer', 'exists:activities,id'],
            'kode_sertifikat' => ['required', 'string', 'max:100', Rule::unique('certificates', 'kode_sertifikat')->ignore($m?->id)],
            'file_sertifikat' => ['required', 'string', 'max:500'],
            'tanggal_terbit' => ['required', 'date'],
            'status' => ['required', Rule::in(['Diterbitkan', 'Belum Diterbitkan'])],
        ];
    }

    private function blokir(Certificate $c): ?string
    {
        return match (true) {
            $c->sumber === 'sistem' => 'Sertifikat ini diterbitkan sistem. Kelola lewat tab Penerima.',
            (bool) $c->revoked_at => 'Sertifikat sudah dicabut dan tidak bisa diubah.',
            default => null,
        };
    }

    public function save(Model $m, array $data, Request $request): void
    {
        abort_if($m->exists && $why = $this->blokir($m), 422, $why ?? '');
        parent::save($m, $data, $request);
    }

    public function deleteBlocker(Model $m): ?string
    {
        return $this->blokir($m);
    }

    public function labels(): array
    {
        return $this->labels;
    }

    public function meta(): array
    {
        return [
            'kursus' => self::options(Course::orderBy('nama_kelas')->get(['id', 'nama_kelas']), 'nama_kelas'),
            'kegiatan' => self::options(Activity::orderByDesc('waktu_mulai')->get(['id', 'nama_kegiatan']), 'nama_kegiatan'),
        ];
    }

    public function summary(Request $request): ?array
    {
        return Certificate::berlaku()->where('sumber', 'manual')->selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status')->all();
    }
}
