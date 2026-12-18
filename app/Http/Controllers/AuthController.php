<?php

namespace App\Http\Controllers;

use App\Services\SystemActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Show login form.
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Handle login request.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(
            Str::lower($request->input('username')) . '|' . $request->ip()
        );

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'username' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        if (!Auth::attempt([
            'username' => $credentials['username'],
            'password' => $credentials['password'],
            'is_active' => true,
        ], $request->boolean('remember'))) {

            RateLimiter::hit($throttleKey, 60);

            app(SystemActivityLogger::class)->logAuth(
                action: SystemActivityLogger::ACTION_LOGIN_FAILED,
                status: SystemActivityLogger::STATUS_FAILED,
                description: "Percobaan login gagal untuk username '{$credentials['username']}'.",
                actor: null,
                properties: ['username' => $credentials['username']],
                request: $request
            );

            throw ValidationException::withMessages([
                'username' => 'Username atau password salah.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();

        $user = Auth::user();

        app(SystemActivityLogger::class)->logAuth(
            action: SystemActivityLogger::ACTION_LOGIN,
            status: SystemActivityLogger::STATUS_SUCCESS,
            description: "User '{$user->username}' berhasil login.",
            actor: $user,
            properties: ['username' => $user->username],
            request: $request
        );


        if ($user->must_change_password) {
            return redirect()->route('password.change');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        $user = $request->user();

        $user->update([
            'password' => $validated['password'],
            'must_change_password' => false,
        ]);

    
        return redirect()
            ->intended(route('dashboard'))
            ->with('success', 'Password berhasil diubah.');
    }

    /**
     * Logout current user.
     */
    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user) {
            app(SystemActivityLogger::class)->logAuth(
                action: SystemActivityLogger::ACTION_LOGOUT,
                status: SystemActivityLogger::STATUS_SUCCESS,
                description: "User '{$user->username}' logout.",
                actor: $user,
                properties: ['username' => $user->username],
                request: $request
            );
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}