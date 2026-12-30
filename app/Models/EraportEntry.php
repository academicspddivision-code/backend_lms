<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EraportEntry extends Model
{
    use HasFactory;

    protected $table = 'eraport_entries';

    protected $fillable = [
        'batch_id',
        'user_id',
        'mentor_id',
        'kelas_label',
        'sekolah_label',
        'program_label',
        'platform',
        'category',
        'avg_project_score',
        'logic_score',
        'logic_predicate',
        'creativity_score',
        'creativity_predicate',
        'mentor_note',
        'hadir_count',
        'sakit_count',
        'izin_count',
        'alpha_count',
        'locked_at',
        'locked_by',
        'manual_at',
        'manual_by',
        'lampiran_path',
        'lampiran_nama',
    ];

    /** Fields the automatic sync fills; changing one by hand protects the entry from being overwritten. */
    public const OTOMATIS = [
        'avg_project_score', 'logic_score', 'logic_predicate', 'creativity_score', 'creativity_predicate',
        'hadir_count', 'sakit_count', 'izin_count', 'alpha_count',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $e) {
            if ($e->isDirty(self::OTOMATIS)) {
                $e->manual_at = now();
                $e->manual_by = auth()->id();
            }
        });
    }

    protected $casts = [
        'avg_project_score' => 'decimal:2',
        'logic_score' => 'decimal:2',
        'creativity_score' => 'decimal:2',
        'locked_at' => 'datetime',
        'manual_at' => 'datetime',
    ];

    // Relationships
    public function batch()
    {
        return $this->belongsTo(EraportBatch::class, 'batch_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function mentor()
    {
        return $this->belongsTo(User::class, 'mentor_id');
    }

    public function lockedBy()
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    // Helper
    /** Program line of the rapor sheet, e.g. "Ekstrakurikuler CodingMu"; without a program the course name. */
    public static function programKursus(?Course $course): ?string
    {
        return $course?->program ? $course->program->nama_program.' CodingMu' : $course?->nama_kelas;
    }

    public static function predikat($score): ?string
    {
        if ($score === null || $score === '') {
            return null;
        }

        return match (true) {
            $score >= 95 => 'EXCELLENT',
            $score >= 90 => 'VERY GOOD',
            $score >= 80 => 'GOOD',
            default => 'AVERAGE',
        };
    }

    public function isLocked(): bool
    {
        return !is_null($this->locked_at);
    }
}
