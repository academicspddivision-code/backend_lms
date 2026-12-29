<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Support\Tabel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * One admin data module (users, semesters, courses, ...) for AdminResourceController.
 *
 * A subclass says which model it lists, how a row looks in JSON, how to filter/search,
 * how to validate and save a form, and whether a row may be deleted. The controller
 * does the rest (pagination, 404/422 handling, restore of soft-deleted rows).
 */
abstract class Resource
{
    /** Eloquent model class. */
    protected string $model;

    /** Columns searched with ?q= (LIKE %q%). */
    protected array $search = [];

    protected array $with = [];

    protected string $orderBy = 'id';

    protected string $orderDir = 'desc';

    protected int $perPage = Tabel::PER_HALAMAN;

    public bool $softDeletes = false;

    public bool $creatable = true;

    public bool $editable = true;

    public bool $deletable = true;

    /** Indonesian field names for validation messages. */
    protected array $labels = [];

    public function newModel(): Model
    {
        return new $this->model;
    }

    public function find(int $id, bool $withTrashed = false): Model
    {
        $q = ($this->model)::query();
        if ($withTrashed && $this->softDeletes) {
            $q->withTrashed();
        }

        return $q->findOrFail($id);
    }

    public function query(Request $request): Builder
    {
        $q = ($this->model)::query()->with($this->with);

        if ($this->softDeletes && $request->boolean('trashed')) {
            $q->onlyTrashed();
        }

        $this->filter($q, $request);

        $term = trim((string) $request->query('q', ''));
        if ($term !== '') {
            $this->applySearch($q, $term);
        }

        return $this->order($q, $request);
    }

    protected function applySearch(Builder $q, string $term): void
    {
        $table = $this->newModel()->getTable();
        $q->where(function ($w) use ($term, $table) {
            foreach ($this->search as $col) {
                $w->orWhere(str_contains($col, '.') ? $col : "{$table}.{$col}", 'like', "%{$term}%");
            }
        });
    }

    protected function order(Builder $q, Request $request): Builder
    {
        $table = $this->newModel()->getTable();

        return $q->orderBy("{$table}.{$this->orderBy}", $this->orderDir);
    }

    public function perPage(): int
    {
        return $this->perPage;
    }

    /** Extra filters from the query string. */
    protected function filter(Builder $q, Request $request): void {}

    /** One row of the table (and the values for the edit form). */
    abstract public function row(Model $m): array;

    /** Detail view; defaults to the row. */
    public function detail(Model $m): array
    {
        return $this->row($m);
    }

    /** Validation rules; $m is null when creating. */
    public function rules(?Model $m): array
    {
        return [];
    }

    public function labels(): array
    {
        return $this->labels;
    }

    /** Persist validated data. */
    public function save(Model $m, array $data, Request $request): void
    {
        $m->forceFill($data)->save();
    }

    /** A message when this row must not be deleted, otherwise null. */
    public function deleteBlocker(Model $m): ?string
    {
        return null;
    }

    public function delete(Model $m): void
    {
        $m->delete();
    }

    /** Options for filters and form selects (sent once with ?meta=1). */
    public function meta(): array
    {
        return [];
    }

    /** Optional small summary shown above the table. */
    public function summary(Request $request): ?array
    {
        return null;
    }

    // ---------------------------------------------------------------- helpers

    protected function date($v, string $format = 'd M Y'): ?string
    {
        if (! $v) {
            return null;
        }
        try {
            return Carbon::parse($v)->locale('id')->translatedFormat($format);
        } catch (\Throwable) {
            return (string) $v;
        }
    }

    /** Y-m-d for <input type="date">. */
    protected function ymd($v): ?string
    {
        return $v ? Carbon::parse($v)->format('Y-m-d') : null;
    }

    /** Y-m-d\TH:i for <input type="datetime-local">. */
    protected function ymdhm($v): ?string
    {
        return $v ? Carbon::parse($v)->format('Y-m-d\TH:i') : null;
    }

    protected static function options($rows, string $label = 'nama', string $value = 'id'): array
    {
        return collect($rows)->map(fn ($r) => ['value' => $r->{$value}, 'label' => $r->{$label}])->values()->all();
    }
}
