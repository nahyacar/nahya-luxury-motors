<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\IsraeliPhone;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $digits = preg_replace('/\D+/', '', to_western_digits($search));

                $query->where(function ($inner) use ($search, $digits) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%");

                    if ($digits !== null && $digits !== '') {
                        $inner->orWhere('phone', 'like', "%{$digits}%");
                    }
                });
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $totalAdmins = User::query()->where('role', User::ROLE_ADMIN)->count();
        $activeAdmins = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->count();
        $totalStaff = User::query()->where('role', User::ROLE_STAFF)->count();
        $activeAccounts = User::query()->where('is_active', true)->count();

        return view('admin.users.index', compact('users', 'totalAdmins', 'activeAdmins', 'totalStaff', 'activeAccounts', 'search'));
    }

    public function create()
    {
        $user = new User(['role' => User::ROLE_STAFF, 'is_active' => true]);

        return view('admin.users.form', compact('user'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'phone' => normalize_phone($request->input('phone')),
            'username' => $this->normalizedUsername($request->input('username')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'username' => ['nullable', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
            'phone' => ['nullable', 'string', new IsraeliPhone],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_STAFF])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (empty($data['username'])) {
            $data['username'] = User::usernameFromEmail($data['email']);
        }

        $data['is_active'] = $request->boolean('is_active');

        $user = User::create($data);

        ActivityLogger::log(
            'CREATE',
            'users',
            $user->id,
            null,
            $user->only(['name', 'email', 'username', 'phone', 'role', 'is_active']),
            'ui.activity.descriptions.user_created', ['name' => $user->name],
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', __('ui.flash.user_created'));
    }

    public function edit(User $user)
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $request->merge([
            'phone' => normalize_phone($request->input('phone')),
            'username' => $this->normalizedUsername($request->input('username')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'username' => ['nullable', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'phone' => ['nullable', 'string', new IsraeliPhone],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_STAFF])],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isActive = $request->boolean('is_active');
        $newRole = $data['role'];

        if ($user->is(auth()->user()) && $newRole !== $user->role) {
            throw ValidationException::withMessages([
                'role' => __('ui.admin.users.self_role_blocked'),
            ]);
        }

        if ($user->is(auth()->user()) && ! $isActive) {
            throw ValidationException::withMessages([
                'is_active' => __('ui.admin.users.self_deactivate_blocked'),
            ]);
        }

        $losesAdminRole = $user->role === User::ROLE_ADMIN
            && ($newRole !== User::ROLE_ADMIN || ! $isActive);

        if ($losesAdminRole && $user->is_active && $this->activeAdminCount() <= 1) {
            throw ValidationException::withMessages([
                'role' => __('ui.admin.users.last_admin_blocked'),
            ]);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        if (empty($data['username'])) {
            unset($data['username']);

            if (! $user->username) {
                $data['username'] = User::usernameFromEmail($data['email'], $user->id);
            }
        }

        $data['is_active'] = $isActive;

        $old = $user->only(['name', 'email', 'username', 'phone', 'role', 'is_active']);
        $user->update($data);

        ActivityLogger::log(
            'UPDATE',
            'users',
            $user->id,
            $old,
            $user->only(['name', 'email', 'username', 'phone', 'role', 'is_active']),
            'ui.activity.descriptions.user_updated', ['name' => $user->name],
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', __('ui.flash.user_updated'));
    }

    public function toggle(User $user)
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', __('ui.admin.users.self_deactivate_blocked'));
        }

        if ($user->is_active && $this->activeAdminCount() <= 1 && $user->role === User::ROLE_ADMIN) {
            return back()->with('error', __('ui.admin.users.last_admin_blocked'));
        }

        $user->update(['is_active' => ! $user->is_active]);

        ActivityLogger::log(
            'UPDATE',
            'users',
            $user->id,
            ['is_active' => ! $user->is_active],
            ['is_active' => $user->is_active],
            'ui.activity.descriptions.user_toggled', ['name' => $user->name],
        );

        return back()->with('success', __('ui.flash.user_toggled'));
    }

    public function destroy(User $user)
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', __('ui.admin.users.self_delete_blocked'));
        }

        if ($user->is_active && $this->activeAdminCount() <= 1 && $user->role === User::ROLE_ADMIN) {
            return back()->with('error', __('ui.admin.users.last_admin_blocked'));
        }

        $data = $user->only(['name', 'email', 'username', 'phone', 'role']);
        $user->delete();

        ActivityLogger::log(
            'DELETE',
            'users',
            $user->id,
            $data,
            null,
            'ui.activity.descriptions.user_deleted', ['name' => $data['name'] ?? ''],
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', __('ui.flash.user_deleted'));
    }

    private function activeAdminCount(): int
    {
        return User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('is_active', true)
            ->count();
    }

    private function normalizedUsername(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : Str::lower($value);
    }
}
