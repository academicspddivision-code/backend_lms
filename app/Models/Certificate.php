<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'course_id',
        'activities_id',
        'kode_sertifikat',
        'file_sertifikat',
        'tanggal_terbit',
        'status',
    ];

    // Menambahkan cast untuk tanggal_terbit
    protected $casts = [
        'tanggal_terbit' => 'date',
        'revoked_at' => 'datetime',
        'isian' => 'array',
    ];

    /** Not revoked (issued or still in progress). */
    public function scopeBerlaku($query)
    {
        return $query->whereNull('revoked_at');
    }

    // Relasi ke User (Peserta)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relasi ke Course
    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function template()
    {
        return $this->belongsTo(CertificateTemplate::class, 'template_id');
    }

    // Relasi ke Activity
    public function activity()
    {
        return $this->belongsTo(Activity::class, 'activities_id');
    }
}
