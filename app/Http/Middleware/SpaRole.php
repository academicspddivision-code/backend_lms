<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * JSON-friendly role gate for the React SPA API (/api/v1/*).
 *
 * Usage: ->middleware(SpaRole::class.':3') or ':2,3'
 * Mirrors the rules of PesertaMiddleware / MentorMiddleware / SekolahMiddleware,
 * but answers 401/403 as JSON instead of redirecting or rendering an HTML error page.
 */
class SpaRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // Pending/rejected accounts cannot log in; this also ends an older session
        // of an account that an admin rejected afterwards.
        if (! $user->isApproved()) {
            return response()->json(['message' => $user->approvalMessage(), 'code' => 'account_'.$user->approval_status], 403);
        }

        if (! $user->hasVerifiedEmail() && is_null($user->verified_by_admin_at)) {
            return response()->json(['message' => 'Email belum diverifikasi.'], 403);
        }

        $allowed = array_map('intval', $roles);
        if ($allowed && ! in_array((int) $user->role_id, $allowed, true)) {
            return response()->json(['message' => 'Akses ditolak untuk peran ini.'], 403);
        }

        // A school PIC that is not linked to a school yet (users.sekolah_id empty) may still
        // open the SPA: read endpoints answer with empty data (SekolahApiController scopes to
        // a non-existent id), the UI shows a notice. Writes to school data are refused, so
        // nothing is ever stored without a school.
        if ((int) $user->role_id === 6 && ! $user->sekolah_id
            && ! $request->isMethodSafe() && $request->is('api/v1/sekolah/*')) {
            return response()->json([
                'message' => 'Akun sekolah belum terhubung dengan data sekolah. Hubungi admin untuk menautkan akun ini ke sekolah.',
                'code' => 'sekolah_unlinked',
            ], 403);
        }

        return $next($request);
    }
}
