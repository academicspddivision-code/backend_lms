<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerifyEmailController extends Controller
{
    /**
     * Mark the email address as verified. Opened from the link in the email, possibly on another
     * device, so no login is needed: the signature and the hash of the address are the proof.
     */
    public function __invoke(Request $request, string $id, string $hash): RedirectResponse
    {
        // Relative signature (links on the frontend domain) or absolute (emails sent earlier)
        $signed = $request->hasValidSignature(false) || $request->hasValidSignature();
        $user = $signed ? User::find($id) : null;

        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            abort_unless(config('lms.spa_default'), 403);

            return redirect()->away('/app/verifikasi-email?tautan=tidak-berlaku');
        }

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        $loggedIn = $request->user()?->is($user);

        if (! config('lms.spa_default')) {
            return redirect()->away(route($loggedIn ? 'dashboard' : 'login', [], false).'?verified=1');
        }

        return redirect()->away($loggedIn ? '/app/dashboard' : '/app/login?verifikasi=ok');
    }
}
