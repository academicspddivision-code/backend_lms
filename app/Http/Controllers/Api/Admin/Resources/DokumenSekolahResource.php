<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Http\Controllers\Api\SekolahApiController;
use App\Models\SchoolDocument;
use App\Models\Sekolah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Dokumen Sekolah: read-only list + download (Admin\SchoolDocumentController has no edit either). */
class DokumenSekolahResource extends Resource
{
    protected string $model = SchoolDocument::class;

    protected array $search = ['file_name', 'document_type'];

    protected array $with = ['sekolah:id,nama_sekolah', 'uploadedBy:id,name'];

    public bool $creatable = false;

    public bool $editable = false;

    public bool $deletable = false;

    protected function filter(Builder $q, Request $request): void
    {
        if ($request->filled('sekolah_id')) {
            $q->where('sekolah_id', (int) $request->sekolah_id);
        }
        if ($request->filled('document_type')) {
            $q->where('document_type', $request->document_type);
        }
    }

    public function row(Model $d): array
    {
        $size = (int) $d->file_size;

        return [
            'id' => $d->id,
            'sekolah' => $d->sekolah?->nama_sekolah,
            'jenis' => SekolahApiController::DOCUMENT_TYPES[$d->document_type] ?? $d->document_type,
            'file_name' => $d->file_name,
            'ukuran' => $size >= 1048576 ? number_format($size / 1048576, 1).' MB' : max(1, round($size / 1024)).' KB',
            'diunggah_oleh' => $d->uploadedBy?->name,
            'tanggal' => $this->date($d->created_at, 'd M Y H:i'),
            'download_url' => '/api/v1/admin/dokumen-sekolah/'.$d->id.'/download',
        ];
    }

    public function meta(): array
    {
        return [
            'sekolah' => self::options(Sekolah::orderBy('nama_sekolah')->get(['id', 'nama_sekolah']), 'nama_sekolah'),
            'jenis' => collect(SekolahApiController::DOCUMENT_TYPES)->map(fn ($l, $v) => ['value' => $v, 'label' => $l])->values(),
        ];
    }
}
