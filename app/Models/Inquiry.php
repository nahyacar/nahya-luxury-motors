<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    use HasFactory;

    protected $fillable = ['car_id', 'name', 'email', 'phone', 'preferred_contact_time', 'message', 'status'];

    protected function phone(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? format_phone($value) : $value,
            set: fn (?string $value) => normalize_phone($value) ?: null,
        );
    }

    public function car()
    {
        return $this->belongsTo(Car::class);
    }

    /**
     * Inquiries the showroom has not answered yet.
     */
    public function scopeUnanswered($query)
    {
        return $query->where('status', '!=', 'replied');
    }
}
