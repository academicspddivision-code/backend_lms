<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Rincian kegiatan satu pertemuan (1:1 dengan Meeting). */
class CourseSession extends Model
{
    protected $fillable = [
        'meeting_id', 'tujuan', 'materi', 'kegiatan_khusus', 'durasi_menit',
        'catatan_mentor', 'lampiran', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'lampiran' => 'array',
        'durasi_menit' => 'integer',
    ];

    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }
}
