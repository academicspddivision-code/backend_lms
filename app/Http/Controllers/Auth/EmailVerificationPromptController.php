<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationPromptController extends Controller
{
    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        // The SPA page replaces the old Blade page; it sends verified users on to the dashboard
        if (config('lms.spa_default')) {
            return redirect()->away('/app/verifikasi-email');
        }

        return $request->user()->hasVerifiedEmail()
            ? redirect()->intended(route('peserta.dashboard'))
            : view('auth.verify-email');
    }
}
