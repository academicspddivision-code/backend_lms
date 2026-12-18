<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class FaqResource extends Resource
{
    protected string $model = Faq::class;

    protected array $search = ['question', 'answer', 'category'];

    public bool $softDeletes = true;

    protected array $labels = ['question' => 'Pertanyaan', 'answer' => 'Jawaban', 'category' => 'Kategori'];

    protected function filter(Builder $q, Request $request): void
    {
        if ($request->filled('is_active')) {
            $q->where('is_active', $request->boolean('is_active'));
        }
    }

    public function row(Model $f): array
    {
        $plain = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $f->answer), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return [
            'id' => $f->id,
            'question' => $f->question,
            'answer' => $f->answer,          // HTML (edited as text in the SPA)
            'answer_preview' => mb_strimwidth($plain, 0, 140, '…'),
            'category' => $f->category,
            'is_active' => (bool) $f->is_active,
            'deleted' => (bool) $f->deleted_at,
        ];
    }

    public function rules(?Model $m): array
    {
        return [
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:20000'],
            'category' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function save(Model $f, array $data, Request $request): void
    {
        $f->forceFill([
            'question' => $data['question'],
            'answer' => $data['answer'],
            'category' => $data['category'] ?? null,
            'is_active' => ! empty($data['is_active']) ? 1 : 0,
        ]);
        $f->exists ? $f->updated_by = $request->user()->id : $f->created_by = $request->user()->id;
        $f->save();
    }

    public function delete(Model $f): void
    {
        $f->forceFill(['deleted_by' => auth()->id()])->save();
        $f->delete();
    }
}
