<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/** Verification email for the React SPA (/app/verifikasi-email). */
class EmailVerificationApiController extends Controller
{
    /** POST /api/v1/email/verification-notification */
    public function send(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isVerified()) {
            return response()->json(['ok' => true, 'verified' => true, 'message' => 'Email sudah diverifikasi.']);
        }

        // Generated address (accounts made without an email): nobody can open that inbox
        if ($user->email_is_placeholder) {
            return response()->json(['message' => 'Akun ini belum memakai email asli. Hubungi Admin untuk verifikasi.'], 422);
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (TransportExceptionInterface $e) {
            report($e);

            return response()->json(['message' => 'Email verifikasi gagal dikirim. Coba lagi beberapa saat atau hubungi Admin.'], 503);
        }

        return response()->json(['ok' => true, 'verified' => false, 'message' => 'Email verifikasi sudah dikirim.']);
    }
}
