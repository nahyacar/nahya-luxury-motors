<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;

class Customer extends Model
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'full_name',
        'entity_type',
        'business_name',
        'business_number',
        'email',
        'phone',
        'national_id',
        'city',
        'address',
        'notes',
    ];

    public function isBusiness(): bool
    {
        return $this->entity_type === 'business';
    }

    protected function phone(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? format_phone($value) : $value,
            set: fn (?string $value) => normalize_phone($value) ?: null,
        );
    }

    protected function nationalId(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? normalize_national_id($value) : $value,
            set: fn (?string $value) => normalize_national_id($value) ?: null,
        );
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * Where the SMS channel should deliver the message.
     */
    public function routeNotificationForSms(Notification $notification): ?string
    {
        return e164_phone($this->phone) ?: null;
    }

    /**
     * Search by name, email, phone or national ID.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $digits = preg_replace('/\D+/', '', to_western_digits($term));

        return $query->where(function (Builder $q) use ($term, $digits) {
            $q->where('full_name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%");

            if ($digits !== null && $digits !== '') {
                $q->orWhere('phone', 'like', "%{$digits}%")
                    ->orWhere('national_id', 'like', "%{$digits}%");
            }
        });
    }
}
