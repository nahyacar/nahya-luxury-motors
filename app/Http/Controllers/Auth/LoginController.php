<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show()
    {
        if (! setup_is_complete()) {
            return redirect()->route('setup.show');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:160'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $login = trim($credentials['email']);
        $isEmail = filter_var($login, FILTER_VALIDATE_EMAIL) !== false;

        $attempt = [
            ($isEmail ? 'email' : 'username') => $isEmail ? $login : Str::lower($login),
            'password' => $credentials['password'],
        ];

        if (! Auth::attempt($attempt, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => [__('ui.flash.login_failed')],
            ]);
        }

        $user = Auth::user();

        if (! $user->isStaff() || ! $user->is_active) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => [__('ui.flash.login_forbidden')],
            ]);
        }

        $user->update(['last_login_at' => now()]);

        $request->session()->regenerate();

        ActivityLogger::log('LOGIN', 'users', $user->id, null, ['email' => $user->email, 'username' => $user->username], 'ui.activity.descriptions.login', ['name' => $user->name]);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if ($user) {
            ActivityLogger::log('LOGOUT', 'users', $user->id, ['email' => $user->email, 'username' => $user->username], null, 'ui.activity.descriptions.logout', ['name' => $user->name]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
