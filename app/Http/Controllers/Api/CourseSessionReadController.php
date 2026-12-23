<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseSessionResource;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only session details for Mentor, Peserta and Sekolah:
 * GET /api/v1/{mentor/kelas|peserta/kursus|sekolah/kursus}/{course}/pertemuan
 * Each role only reaches its own courses; Mentor and Peserta also get their own attendance.
 */
class CourseSessionReadController extends Controller
{
    public function mentor(Request $request, int $course): JsonResponse
    {
        abort_unless($request->user()->mentorCourses()->whereKey($course)->exists(), 403, 'Bukan kursus Anda.');

        return $this->sessions($course, true, $request->user()->id);
    }

    public function peserta(Request $request, int $course): JsonResponse
    {
        $id = $request->user()->id;
        abort_unless(Enrollment::where('user_id', $id)->where('course_id', $course)->exists(), 403, 'Anda tidak terdaftar di kursus ini.');

        return $this->sessions($course, false, $id);
    }

    public function sekolah(Request $request, int $course): JsonResponse
    {
        $sid = (int) $request->user()->sekolah_id;
        $allowed = $sid && (Course::whereKey($course)->where('sekolah_id', $sid)->exists()
            || Enrollment::where('course_id', $course)
                ->whereIn('user_id', User::where('role_id', 3)->where('sekolah_id', $sid)->select('id'))->exists());
        abort_unless($allowed, 403, 'Kursus ini bukan milik sekolah Anda.');

        return $this->sessions($course, false, null);
    }

    private function sessions(int $courseId, bool $internal, ?int $userId): JsonResponse
    {
        $meetings = Meeting::with('session')->where('course_id', $courseId)->orderBy('pertemuan')->orderBy('id')->get();
        $own = $userId
            ? Attendance::where('user_id', $userId)->whereIn('meeting_id', $meetings->pluck('id'))->pluck('status', 'meeting_id')
            : collect();
        $lewat = $meetings->filter(fn ($m) => $m->tanggal_pelaksanaan && $m->tanggal_pelaksanaan->lte(today()))->count();

        return response()->json([
            'data' => $meetings->map(fn ($m) => (new CourseSessionResource($m, $internal))->resolve() + [
                'selesai' => (bool) $m->tanggal_pelaksanaan?->lt(today()),
                'statusAbsen' => $own[$m->id] ?? null,
            ])->values(),
            'progress' => [
                'total' => $meetings->count(),
                'berjalan' => $lewat,
                'hadir' => $own->filter(fn ($s) => $s === 'Hadir')->count(),
            ],
        ]);
    }
}
