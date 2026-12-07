<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'name_he', 'slug', 'country', 'logo_path'];

    public function getDisplayNameAttribute(): string
    {
        return app()->getLocale() === 'he' && filled($this->name_he)
            ? $this->name_he
            : $this->name;
    }

    public function carModels()
    {
        return $this->hasMany(CarModel::class);
    }

    public function cars()
    {
        return $this->hasMany(Car::class);
    }
}
