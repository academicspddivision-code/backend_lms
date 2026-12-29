<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Http\Request;

/** 404 when the record does not exist, 403 when it belongs to another mentor. Admin (role 1) may open every class. */
trait FindsOwnCourse
{
    protected function ownCourse(Request $request, int $id): Course
    {
        $course = Course::find($id);
        abort_unless($course, 404, 'Kelas tidak ditemukan.');
        abort_unless((int) $request->user()->role_id === 1 || $request->user()->mentorCourses()->whereKey($id)->exists(), 403, 'Bukan kelas Anda.');

        return $course;
    }

    protected function ownAssignment(Request $request, int $id): Assignment
    {
        $assignment = Assignment::with('meeting')->find($id);
        abort_unless($assignment?->meeting, 404, 'Tugas tidak ditemukan.');
        $this->ownCourse($request, (int) $assignment->meeting->course_id);

        return $assignment;
    }
}
