<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Configuration\Routes;
use App\Http\Middleware\DivisiMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // $middleware->append(DivisiMiddleware::class);

        // Behind Render's (or any) TLS-terminating proxy: honour X-Forwarded-* so URLs,
        // redirects and secure cookies use https.
        $middleware->trustProxies(at: '*');

        // Already logged in and opening a guest page (/login, /register, ...): go to the SPA
        // login, which shows who is logged in (with a logout button) and sends Mentor,
        // Peserta and Sekolah on to /app/dashboard. The Blade /login would otherwise skip
        // the form and keep the old session (e.g. an Admin) without saying so.
        $middleware->redirectUsersTo(fn () => config('lms.spa_default') ? '/app/login' : '/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
