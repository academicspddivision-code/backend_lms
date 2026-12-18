<?php

namespace App\Http\Controllers\Api\Admin\Resources;

use App\Models\HelpdeskTicket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Helpdesk tickets list; the thread, replies and closing are in AdminActionController. */
class HelpdeskResource extends Resource
{
    protected string $model = HelpdeskTicket::class;

    protected array $with = ['user:id,name,email,role_id'];

    protected string $orderBy = 'updated_at';

    public bool $creatable = false;

    public bool $editable = false;

    public bool $deletable = false;

    public function query(Request $request): Builder
    {
        return parent::query($request)->withCount('messages')->withMax('messages', 'created_at');
    }

    protected function filter(Builder $q, Request $request): void
    {
        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }
    }

    protected function applySearch(Builder $q, string $term): void
    {
        $q->where(fn ($w) => $w->where('subject', 'like', "%{$term}%")->orWhere('guest_name', 'like', "%{$term}%")
            ->orWhere('guest_email', 'like', "%{$term}%")->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")));
    }

    public function row(Model $t): array
    {
        return [
            'id' => $t->id,
            'subject' => $t->subject,
            'pengirim' => $t->user?->name ?? $t->guest_name ?? 'Tamu',
            'kontak' => $t->user?->email ?? $t->guest_email ?? $t->guest_phone,
            'tamu' => ! $t->user_id,
            'status' => $t->status,
            'pesan' => (int) ($t->messages_count ?? 0),
            'terakhir' => $this->date($t->messages_max_created_at ?? $t->updated_at, 'd M Y H:i'),
            'dibuat' => $this->date($t->created_at, 'd M Y H:i'),
        ];
    }

    public function summary(Request $request): ?array
    {
        return HelpdeskTicket::selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status')->all();
    }
}
