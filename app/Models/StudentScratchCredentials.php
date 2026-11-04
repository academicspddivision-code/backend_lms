<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentScratchCredentials extends Model
{
    protected $table = 'student_scratch_credentials';

    protected $fillable = [
        'user_id',
        'scratch_username',
        'scratch_password',
        'credentials_created_at',
        'credentials_updated_at',
    ];

    protected $casts = [
        'credentials_created_at' => 'datetime',
        'credentials_updated_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relasi ke User
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}