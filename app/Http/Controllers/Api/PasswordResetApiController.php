<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Forgot / reset password for the React SPA (/app/lupa-password, /app/reset-password).
 * Same password broker as the Blade pages, but answers JSON.
 */
class PasswordResetApiController extends Controller
{
    /** POST /api/v1/forgot-password */
    public function send(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        try {
            Password::sendResetLink($credentials);
        } catch (TransportExceptionInterface $e) {
            report($e);

            // Drop the token: otherwise the 60 s throttle blocks the retry of a mail never sent.
            if ($user = Password::getUser($credentials)) {
                Password::deleteToken($user);
            }

            return response()->json(['message' => 'Email reset gagal dikirim. Coba lagi beberapa saat atau hubungi Admin.'], 503);
        }

        // One answer for every outcome, so the form does not tell which emails have an account.
        return response()->json([
            'ok' => true,
            'message' => 'Jika email tersebut terdaftar, tautan untuk membuat password baru sudah dikirim.',
        ]);
    }

    /** POST /api/v1/reset-password */
    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::min(8)->letters()->numbers()],
        ], [
            'token.required' => 'Tautan reset tidak lengkap. Minta tautan baru.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.letters' => 'Password harus mengandung huruf.',
            'password.numbers' => 'Password harus mengandung angka.',
        ]);

        $status = Password::reset($data, function (User $user) use ($data) {
            $user->forceFill([
                'password' => Hash::make($data['password']),
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'token' => 'Tautan reset tidak berlaku untuk email ini, sudah dipakai, atau kedaluwarsa. Minta tautan baru.',
            ]);
        }

        return response()->json(['ok' => true, 'message' => 'Password berhasil diubah. Silakan login.']);
    }
}
