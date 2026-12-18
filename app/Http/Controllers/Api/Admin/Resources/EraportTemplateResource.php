<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Models\EraportTemplate;
use App\Models\Jenjang;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * E-raport templates: name, code, jenjang and the active flag are edited here. The layout itself
 * (HTML/CSS/background image) is technical and is left as it is (EraportTemplateController).
 */
class EraportTemplateResource extends Resource
{
    protected string $model = EraportTemplate::class;

    protected array $search = ['name', 'code'];

    public bool $creatable = false;

    protected array $labels = ['name' => 'Nama template', 'code' => 'Kode', 'jenjang_id' => 'Jenjang'];

    private ?array $jenjangNames = null;

    public function query(\Illuminate\Http\Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return parent::query($request)->withCount('batches');
    }

    public function row(Model $t): array
    {
        $this->jenjangNames ??= Jenjang::pluck('nama_jenjang', 'id')->all();

        return [
            'id' => $t->id,
            'name' => $t->name,
            'code' => $t->code,
            'layout_type' => $t->layout_type === 'background_overlay' ? 'Gambar latar' : 'HTML',
            'jenjang_id' => $t->jenjang_id,
            'jenjang' => $this->jenjangNames[$t->jenjang_id] ?? 'Semua jenjang',
            'is_active' => (bool) $t->is_active,
            'batch' => $t->batches_count ?? $t->batches()->count(),
        ];
    }

    public function rules(?Model $m): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:100'],
            'jenjang_id' => ['nullable', 'integer', 'exists:jenjang,id'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function save(Model $t, array $data, Request $request): void
    {
        $t->forceFill([
            'name' => $data['name'],
            'code' => $data['code'] ?? null,
            'jenjang_id' => $data['jenjang_id'] ?? null,
            'is_active' => ! empty($data['is_active']) ? 1 : 0,
        ])->save();
    }

    public function deleteBlocker(Model $t): ?string
    {
        return $t->batches()->exists() ? 'Template sudah dipakai batch e-raport sehingga tidak bisa dihapus.' : null;
    }

    public function meta(): array
    {
        return ['jenjang' => self::options(Jenjang::orderBy('id')->get(['id', 'nama_jenjang']), 'nama_jenjang')];
    }
}
