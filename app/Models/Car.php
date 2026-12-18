<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Car extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'brand_id',
        'car_model_id',
        'created_by',
        'stock_no',
        'license_plate',
        'title',
        'year',
        'price',
        'original_price',
        'cost_price',
        'purchased_from',
        'purchase_date',
        'purchase_invoice_no',
        'mileage',
        'previous_owners',
        'transmission',
        'fuel_type',
        'body_type',
        'color',
        'engine',
        'horsepower',
        'drivetrain',
        'seats',
        'condition',
        'status',
        'is_featured',
    ];

    protected $hidden = ['license_plate'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'original_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'purchase_date' => 'date',
            'year' => 'integer',
            'mileage' => 'integer',
            'previous_owners' => 'integer',
            'horsepower' => 'integer',
            'seats' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    public function hasDiscount(): bool
    {
        return $this->original_price !== null
            && (float) $this->original_price > (float) $this->price;
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function carModel()
    {
        return $this->belongsTo(CarModel::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function images()
    {
        return $this->hasMany(CarImage::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    public function primaryImage()
    {
        return $this->hasOne(CarImage::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 'available');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
                ->orWhere('stock_no', 'like', "%{$term}%")
                ->orWhereHas('brand', function (Builder $b) use ($term) {
                    $b->where('name', 'like', "%{$term}%")
                        ->orWhere('name_he', 'like', "%{$term}%");
                })
                ->orWhereHas('carModel', function (Builder $m) use ($term) {
                    $m->where('name', 'like', "%{$term}%")
                        ->orWhere('name_he', 'like', "%{$term}%");
                });
        });
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['brand_id'] ?? null, fn (Builder $q, $v) => $q->where('brand_id', $v))
            ->when($filters['status'] ?? null, fn (Builder $q, $v) => $q->where('status', $v))
            ->when($filters['body_type'] ?? null, fn (Builder $q, $v) => $q->where('body_type', $v))
            ->when($filters['transmission'] ?? null, fn (Builder $q, $v) => $q->where('transmission', $v))
            ->when($filters['fuel_type'] ?? null, fn (Builder $q, $v) => $q->where('fuel_type', $v))
            ->when($filters['condition'] ?? null, fn (Builder $q, $v) => $q->where('condition', $v))
            ->when($filters['year_from'] ?? null, fn (Builder $q, $v) => $q->where('year', '>=', $v))
            ->when($filters['year_to'] ?? null, fn (Builder $q, $v) => $q->where('year', '<=', $v))
            ->when($filters['min_price'] ?? null, fn (Builder $q, $v) => $q->where('price', '>=', $v))
            ->when($filters['max_price'] ?? null, fn (Builder $q, $v) => $q->where('price', '<=', $v))
            ->when($filters['search'] ?? null, fn (Builder $q, $v) => $q->search($v));
    }

    public function scopeSortBy(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'year_desc' => $query->orderByDesc('year'),
            'mileage_asc' => $query->orderBy('mileage'),
            default => $query->orderByDesc('is_featured')->orderByDesc('created_at'),
        };
    }

    public function getAgeAttribute(): int
    {
        return max(0, (int) date('Y') - (int) $this->year);
    }
}
