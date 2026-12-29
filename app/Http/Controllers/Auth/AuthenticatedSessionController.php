<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(Request $request): View|RedirectResponse
    {
        // The SPA login replaces the old Blade form. Relative Location: a proxying domain is kept.
        if (config('lms.spa_default')) {
            $query = $request->getQueryString();

            return redirect()->away('/app/login'.($query ? '?'.$query : ''));
        }

        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return $this->authenticated($request, Auth::user());
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        // Back to the login page (React), so the next account can sign in right away
        return redirect(config('lms.spa_default') ? '/app/login' : '/');
    }

    protected function authenticated(Request $request, $user)
    {
        Cache::flush();

        // ✅ Cek verifikasi email
        if (!$user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        // Send Admin / Mentor / Peserta / Sekolah to the React SPA (config/lms.php)
        if (config('lms.spa_default') && in_array((int) $user->role_id, \App\Http\Middleware\RedirectToSpaDashboard::SPA_ROLES, true)) {
            return redirect('/app/dashboard');
        }

        if ($user->role_id == '1') // 1 = Admin
        {
            return redirect()->route('admin.dashboard')->with('status', 'Welcome to your dashboard');
        }
        if ($user->role_id == '2') // 2 = Mentor
        {
            return redirect()->route('mentor.dashboard')->with('status', 'Welcome to your dashboard');
        }
        if ($user->role_id == '3') // 3 = Peserta
        {
            return redirect()->route('peserta.dashboard')->with('status', 'Welcome to your dashboard');
        }
        if ($user->role_id == '4') // 4 = karyawan
        {
            return redirect()->route('karyawan.dashboard')->with('status', 'Welcome to your dashboard');
        }
        if ($user->role_id == '6') // 6 = Sekolah
        {
            return redirect()->route('sekolah.dashboard')->with('status', 'Welcome to your dashboard');
        }
        if ($user->role_id == '0') // 0 = User Biasa
        {
            return redirect()->route('user.dashboard')->with('status', 'Welcome to your dashboard');
        }
        return redirect('/')->with('status', 'Logged in successfully');
    }
}
