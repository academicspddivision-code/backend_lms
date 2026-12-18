<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends Admin (1), Mentor (2), Peserta (3) and Sekolah (6) from the old Blade dashboards
 * to the React dashboard at /app/dashboard, whatever brought them there:
 * the Blade login, e-mail verification, or an old link or bookmark.
 *
 * On only when config('lms.spa_default') is true (env LMS_SPA_DEFAULT).
 * Karyawan (4) has no React screens: it stays on Blade (the generic /dashboard
 * sends it to its own Blade dashboard). /admin/dashboard itself is not redirected:
 * Admin still reaches the Blade admin modules from there.
 * Add ?legacy=1 to the URL to open the old Blade dashboard anyway.
 */
class RedirectToSpaDashboard
{
    public const SPA_ROLES = [1, 2, 3, 6];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (config('lms.spa_default')
            && $user
            && $request->isMethod('GET')
            && ! $request->expectsJson()
            && ! $request->boolean('legacy')
            && in_array((int) $user->role_id, self::SPA_ROLES, true)) {
            // Relative URL: an absolute one could switch host and lose the session cookie.
            return redirect('/app/dashboard');
        }

        // The generic /dashboard (Breeze "You're logged in!") is not a real page for
        // Admin / Karyawan: send them to their own Blade dashboard.
        if ($user && $request->routeIs('dashboard') && $request->isMethod('GET')) {
            $home = match ((int) $user->role_id) {
                1 => route('admin.dashboard', [], false),
                4 => route('karyawan.dashboard', [], false),
                default => null,
            };
            if ($home) {
                return redirect($home);
            }
        }

        return $next($request);
    }
}
