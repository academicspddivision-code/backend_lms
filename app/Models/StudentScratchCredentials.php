<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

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

    protected $hidden = ['scratch_password'];

    /** Encrypted in the database. Rows written before that are still read as they are. */
    protected function scratchPassword(): Attribute
    {
        return Attribute::make(
            get: function ($v) {
                try {
                    return $v === null ? null : Crypt::decryptString($v);
                } catch (\Throwable) {
                    return $v;
                }
            },
            set: fn ($v) => self::enkripsi($v),
        );
    }

    /** For bulk insert(), which skips the attribute above. */
    public static function enkripsi(?string $v): ?string
    {
        return $v === null || $v === '' ? null : Crypt::encryptString($v);
    }

    /** Accounts not given to a student yet. */
    public function scopeStok($q)
    {
        return $q->whereNull('user_id');
    }

    /**
     * Relasi ke User
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}