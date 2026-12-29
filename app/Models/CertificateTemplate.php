<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Certificate background plus the texts placed on it. Positions are percentages of the page. */
class CertificateTemplate extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['fields' => 'array', 'is_active' => 'boolean'];

    public function certificates()
    {
        return $this->hasMany(Certificate::class, 'template_id');
    }
}
