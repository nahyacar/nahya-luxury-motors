<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_no',
        'car_id',
        'customer_id',
        'user_id',
        'sale_price',
        'discount',
        'total_amount',
        'payment_method',
        'payment_status',
        'status',
        'vat_track',
        'purchase_price',
        'sale_date',
        'notes',
        'cancelled_at',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'sale_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'purchase_price' => 'decimal:2',
            'sale_date' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    /**
     * The primary document handed to the customer (never a receipt or credit note).
     */
    public function primaryDocument(): ?Document
    {
        $documents = $this->relationLoaded('documents') ? $this->documents : $this->documents()->get();

        return $documents
            ->whereIn('type', [
                Document::TYPE_TAX_INVOICE,
                Document::TYPE_TAX_INVOICE_RECEIPT,
                Document::TYPE_BUSINESS_INVOICE,
                Document::TYPE_SALE_CONFIRMATION,
            ])
            ->sortByDesc('id')
            ->first();
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function car()
    {
        return $this->belongsTo(Car::class)->withTrashed();
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
