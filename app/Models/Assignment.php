<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Assignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'meeting_id',
        'judul',
        'deskripsi',
        'file_attachment',
        'deadline',
        'tipe',
        'status',
        'published_at',
        'soal',
    ];

    /** Holds the answer key, so it never leaves through toArray()/JSON by accident. */
    protected $hidden = ['soal'];

    protected $casts = [
        'deadline' => 'datetime',
        'published_at' => 'datetime',
        'soal' => 'array',
    ];

    /** What students may see: drafts are for the mentor only. */
    public function scopeTerbit($query)
    {
        return $query->where('assignments.status', 'terbit');
    }

    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }

    public function submissions()
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function submissionBy($userId)
    {
        return $this->submissions()->where('user_id', $userId)->first();
    }
}
