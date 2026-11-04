<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\DashboardMetricsService;
use App\Models\StudentScratchCredentials;
use App\Models\Course;

class PesertaController extends Controller
{
    public function index(Request $request, DashboardMetricsService $metrics)
    {
        $data = $metrics->peserta($request->user()->id);

        // Load Scratch credentials for current user
        $scratchCredentials = StudentScratchCredentials::where('user_id', $request->user()->id)->first();
        $data['scratchCredentials'] = $scratchCredentials;

        // Quick action: hanya tugas yang masih berlangsung (deadline belum lewat)
        $courses = Course::with(['assignments' => function ($q) {
            $q->where('deadline', '>=', now())->with('submissions');
        }])
                        ->whereHas('enrollments', function ($q) use ($request) {
                            $q->where('user_id', $request->user()->id)
                              ->where('status', 'aktif');
                        })
                        ->whereHas('assignments', function ($q) {
                            $q->where('deadline', '>=', now());
                        })
                        ->where('status', 'Aktif')
                        ->get();
        $data['courses'] = $courses;

        return view('layouts.peserta.dashboard', $data);
    }
}
