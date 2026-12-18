<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View|RedirectResponse
    {
        // The SPA sign-up (role choice + admin approval) replaces the old Blade form.
        if (config('lms.spa_default')) {
            return redirect('/app/signup');
        }

        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Same rule as the SPA sign-up: a new account waits for admin approval (ACC).
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role_id' => 3,
            'approval_status' => 'pending',
            'registration_data' => ['role' => 'siswa', 'source' => 'blade-register'],
        ]);

        event(new Registered($user));

        return redirect(config('lms.spa_default') ? '/app/login?daftar=pending' : route('login', absolute: false))
            ->with('status', 'Pendaftaran berhasil. Akun Anda menunggu persetujuan Admin sebelum bisa login.');
    }
}
