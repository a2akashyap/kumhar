<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function showLogin(): View
    {
        return view('admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
        ], [], ['login' => 'email or mobile number']);

        $throttleKey = 'admin-login:' . Str::lower($credentials['login']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);
            throw ValidationException::withMessages(['login' => "Too many failed attempts. Try again in {$minutes} minute(s)."]);
        }

        $user = $this->findUser($credentials['login']);

        // One generic message for every failure, so the form does not reveal which accounts exist.
        if (! $user || ! Hash::check($credentials['password'], $user->password) || ! $user->is_active || ! $user->canAccessAdmin()) {
            RateLimiter::hit($throttleKey, 300);
            ActivityLog::record('admin.login_failed', 'Failed admin sign-in for "' . Str::limit($credentials['login'], 60) . '"', $user, [], $user);
            throw ValidationException::withMessages(['login' => 'These details do not match an active admin account.']);
        }

        RateLimiter::clear($throttleKey);
        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        ActivityLog::record('admin.login', "{$user->name} signed in to the admin panel");

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        ActivityLog::record('admin.logout', $request->user()->name . ' signed out');
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'You have been signed out.');
    }

    private function findUser(string $login): ?User
    {
        if (str_contains($login, '@')) {
            return User::where('email', $login)->first();
        }
        $digits = substr(preg_replace('/\D/', '', $login), -10);

        return $digits === '' ? null : User::where('mobile', $digits)->first();
    }
}
