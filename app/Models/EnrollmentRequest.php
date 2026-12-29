<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A student proposed for a course by the PIC of their school; an admin approves or rejects it. */
class EnrollmentRequest extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['reviewed_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class);
    }

    public function pengaju()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function scopePending($q)
    {
        return $q->where('status', 'PENDING');
    }
}
