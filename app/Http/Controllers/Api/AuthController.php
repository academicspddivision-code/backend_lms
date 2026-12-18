<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\AccountNotApprovedException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Spa\SpaController;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Session auth for the React SPA. Same guard, same LoginRequest
 * (rate limiting + validation) as the Blade login, but answers JSON.
 */
class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $request->authenticate();
        } catch (AccountNotApprovedException $e) {
            // Right password, account pending/rejected: keep the specific message.
            throw $e;
        } catch (ValidationException $e) {
            // Same checks as Blade, but with a clear Indonesian message for the SPA form.
            $seconds = RateLimiter::availableIn($request->throttleKey());
            throw ValidationException::withMessages([
                'email' => RateLimiter::tooManyAttempts($request->throttleKey(), 5)
                    ? "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik."
                    : 'Email atau password salah. Periksa kembali, lalu coba lagi.',
            ]);
        }
        $request->session()->regenerate();

        $user = Auth::user();

        if (! $user->isVerified()) {
            return response()->json([
                'user' => SpaController::present($user),
                'redirect' => route('verification.notice', [], false),
                'message' => 'Email belum diverifikasi.',
            ]);
        }

        $present = SpaController::present($user);

        return response()->json([
            'user' => $present,
            // Admin / Karyawan go back to their Blade dashboards.
            'redirect' => $present['role'] ? null : $present['home'],
            'csrf' => csrf_token(),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => SpaController::present($request->user()),
            'csrf' => csrf_token(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['ok' => true, 'csrf' => csrf_token()]);
    }
}
