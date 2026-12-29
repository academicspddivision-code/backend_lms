<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Slides converted from the PPT/PPTX of a lesson (App\Services\SlideDeckService). */
class LessonDeck extends Model
{
    protected $fillable = ['lesson_id', 'path', 'status', 'slides', 'pdf_path', 'error'];

    protected $casts = ['slides' => 'array'];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }
}
