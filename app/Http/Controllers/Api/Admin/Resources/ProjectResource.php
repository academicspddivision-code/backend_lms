<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Models\Course;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Data Projects (peserta web projects): read-only, like ProjectController@index for admin. */
class ProjectResource extends Resource
{
    protected string $model = Project::class;

    protected array $search = ['title'];

    protected array $with = ['user:id,name', 'course:id,nama_kelas'];

    public bool $creatable = false;

    public bool $editable = false;

    public bool $deletable = false;

    protected function filter(Builder $q, Request $request): void
    {
        if ($request->filled('course_id')) {
            $q->where('course_id', (int) $request->course_id);
        }
    }

    protected function applySearch(Builder $q, string $term): void
    {
        $q->where(fn ($w) => $w->where('projects.title', 'like', "%{$term}%")
            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")));
    }

    public function row(Model $p): array
    {
        return [
            'id' => $p->id,
            'title' => $p->title,
            'link' => $p->link_scratch,
            'peserta' => $p->user?->name,
            'kursus' => $p->course?->nama_kelas,
            'dibuat' => $this->date($p->created_at, 'd M Y H:i'),
            'diubah' => $this->date($p->updated_at, 'd M Y H:i'),
        ];
    }

    /** Detail includes the code; the SPA renders it in a sandboxed iframe (scripts off). */
    public function detail(Model $p): array
    {
        return $this->row($p) + ['html' => (string) $p->html_code, 'css' => (string) $p->css_code, 'js' => (string) $p->js_code];
    }

    public function meta(): array
    {
        $ids = Project::query()->distinct()->whereNotNull('course_id')->pluck('course_id');

        return ['kursus' => self::options(Course::whereIn('id', $ids)->orderBy('nama_kelas')->get(['id', 'nama_kelas']), 'nama_kelas')];
    }
}
