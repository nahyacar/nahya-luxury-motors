<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarModel extends Model
{
    use HasFactory;

    protected $fillable = ['brand_id', 'name', 'name_he', 'body_type'];

    public function getDisplayNameAttribute(): string
    {
        return app()->getLocale() === 'he' && filled($this->name_he)
            ? $this->name_he
            : $this->name;
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function cars()
    {
        return $this->hasMany(Car::class);
    }
}
