<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\IsraeliPhone;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function edit()
    {
        return view('admin.account.edit', ['user' => auth()->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $request->merge([
            'phone' => normalize_phone($request->input('phone')),
            'username' => $this->normalizedUsername($request->input('username')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'username' => ['nullable', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'phone' => ['nullable', 'string', new IsraeliPhone],
            'current_password' => ['nullable', 'string'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (empty($data['username'])) {
            unset($data['username']);

            if (! $user->username) {
                $data['username'] = User::usernameFromEmail($data['email'], $user->id);
            }
        }

        if (! empty($data['password'])) {
            if (empty($data['current_password']) || ! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => __('ui.admin.account.wrong_password'),
                ]);
            }
        } else {
            unset($data['password']);
        }

        unset($data['current_password']);

        $old = $user->only(['name', 'email', 'username', 'phone']);
        $user->update($data);

        ActivityLogger::log(
            'UPDATE',
            'users',
            $user->id,
            $old,
            $user->only(['name', 'email', 'username', 'phone']),
            'ui.activity.descriptions.user_updated',
            ['name' => $user->name],
        );

        return redirect()
            ->route('admin.account.edit')
            ->with('success', __('ui.flash.account_updated'));
    }

    private function normalizedUsername(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : Str::lower($value);
    }
}
