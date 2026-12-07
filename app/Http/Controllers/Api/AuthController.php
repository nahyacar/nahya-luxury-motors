<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends ApiController
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:160'],
            'password' => ['required', 'string'],
        ]);

        $login = trim($credentials['email']);

        $user = User::query()
            ->where('email', $login)
            ->orWhere('username', Str::lower($login))
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $user->is_active) {
            return $this->fail('This account has been deactivated.', 403);
        }

        $token = $user->createToken('admin-panel')->plainTextToken;

        $user->forceFill(['last_login_at' => now()])->save();

        ActivityLogger::log('LOGIN', 'users', $user->id, null, ['email' => $user->email, 'username' => $user->username], 'ui.activity.descriptions.login', ['name' => $user->name], $user->id);

        return $this->ok([
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Login successful');
    }

    public function me(Request $request)
    {
        return $this->ok($request->user());
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        ActivityLogger::log('LOGOUT', 'users', $user->id, ['email' => $user->email, 'username' => $user->username], null, 'ui.activity.descriptions.logout', ['name' => $user->name]);

        $user->currentAccessToken()->delete();

        return $this->ok(null, 'Logged out successfully');
    }
}
