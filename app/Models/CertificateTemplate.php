<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Certificate background plus the texts placed on it. Positions are percentages of the page. */
class CertificateTemplate extends Model
{
    /** background_path that starts with this comes with the application (resources/sertifikat), so a redeploy never loses it */
    public const BAWAAN = 'bawaan/';

    protected $guarded = ['id'];

    protected $casts = ['fields' => 'array', 'is_active' => 'boolean'];

    public function certificates()
    {
        return $this->hasMany(Certificate::class, 'template_id');
    }

    /** JPEG bytes of the background, null when the file is gone. */
    public function gambarLatar(): ?string
    {
        if (str_starts_with($this->background_path, self::BAWAAN)) {
            $f = resource_path('sertifikat/'.basename($this->background_path));

            return is_file($f) ? file_get_contents($f) : null;
        }

        return Storage::disk('local')->get($this->background_path);
    }

    /** Does the template print this placeholder, e.g. {{predikat}}? */
    public function memakai(string $placeholder): bool
    {
        return collect($this->fields)->contains(fn ($f) => str_contains((string) ($f['teks'] ?? ''), $placeholder));
    }
}
