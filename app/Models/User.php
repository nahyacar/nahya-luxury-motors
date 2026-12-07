<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_STAFF = 'staff';

    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
        'role',
        'phone',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    protected function phone(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? format_phone($value) : $value,
            set: fn (?string $value) => normalize_phone($value) ?: null,
        );
    }

    /**
     * Build a unique, URL-safe username from an email address. The generated
     * value never contains characters that would be confused with an email,
     * so the login form can always tell the two apart.
     */
    public static function usernameFromEmail(string $email, ?int $ignoreId = null): string
    {
        $base = Str::lower(Str::before($email, '@'));
        $base = preg_replace('/[^a-z0-9._-]+/', '.', $base) ?? '';
        $base = trim($base, '.-_');

        if ($base === '' || strlen($base) < 3) {
            $base = 'user';
        }

        $base = substr($base, 0, 45);
        $candidate = $base;
        $suffix = 1;

        while (static::usernameExists($candidate, $ignoreId)) {
            $suffix++;
            $candidate = substr($base, 0, 45 - strlen((string) $suffix)).$suffix;
        }

        return $candidate;
    }

    private static function usernameExists(string $username, ?int $ignoreId = null): bool
    {
        $query = static::query()->where('username', $username);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Any account that may sign in to the admin panel (administrator or staff).
     */
    public function isStaff(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_STAFF], true);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }
}
