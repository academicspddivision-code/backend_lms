<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A row = this student finished this lesson. */
class LessonProgress extends Model
{
    protected $table = 'lesson_progress';

    public $timestamps = false;

    protected $fillable = ['user_id', 'lesson_id', 'completed_at'];

    protected $casts = ['completed_at' => 'datetime'];
}
