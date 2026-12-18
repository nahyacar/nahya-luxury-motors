<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    use HasFactory;

    public const TYPE_TAX_INVOICE = 'tax_invoice';

    public const TYPE_TAX_INVOICE_RECEIPT = 'tax_invoice_receipt';

    public const TYPE_BUSINESS_INVOICE = 'business_invoice';

    public const TYPE_RECEIPT = 'receipt';

    public const TYPE_CREDIT_NOTE = 'credit_note';

    public const TYPE_SALE_CONFIRMATION = 'sale_confirmation';

    public const STATUS_ISSUED = 'issued';

    public const STATUS_CANCELLED = 'cancelled';

    public const TRACK_STANDARD = 'standard';

    public const TRACK_MARGIN = 'margin';

    public const TRACK_EXEMPT = 'exempt';

    public const TRACK_NONE = 'none';

    public const ALLOCATION_NOT_REQUIRED = 'not_required';

    public const ALLOCATION_PROVIDED = 'provided';

    public const ALLOCATION_MISSING = 'missing';

    protected $fillable = [
        'sale_id',
        'payment_id',
        'parent_id',
        'type',
        'status',
        'driver',
        'sequence_year',
        'number',
        'number_display',
        'issued_at',
        'sale_date',
        'vat_track',
        'vat_rate',
        'gross_total',
        'net_total',
        'vat_amount',
        'margin_purchase',
        'margin_gross',
        'margin_net',
        'margin_vat',
        'allocation_number',
        'allocation_status',
        'allocation_requested_at',
        'seller_snapshot',
        'customer_snapshot',
        'car_snapshot',
        'notes',
        'cancelled_at',
        'cancel_reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'sale_date' => 'date',
            'allocation_requested_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'vat_rate' => 'decimal:2',
            'gross_total' => 'decimal:2',
            'net_total' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'margin_purchase' => 'decimal:2',
            'margin_gross' => 'decimal:2',
            'margin_net' => 'decimal:2',
            'margin_vat' => 'decimal:2',
            'seller_snapshot' => 'array',
            'customer_snapshot' => 'array',
            'car_snapshot' => 'array',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(DocumentEvent::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeIssued($query)
    {
        return $query->where('status', self::STATUS_ISSUED);
    }

    public function scopeOfType($query, string|array $type)
    {
        return is_array($type) ? $query->whereIn('type', $type) : $query->where('type', $type);
    }

    public function isTaxDocument(): bool
    {
        return in_array($this->type, [
            self::TYPE_TAX_INVOICE,
            self::TYPE_TAX_INVOICE_RECEIPT,
            self::TYPE_BUSINESS_INVOICE,
        ], true);
    }

    public function isCreditNote(): bool
    {
        return $this->type === self::TYPE_CREDIT_NOTE;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED || $this->cancelled_at !== null;
    }

    public function isReceipt(): bool
    {
        return $this->type === self::TYPE_RECEIPT;
    }

    public function label(): string
    {
        return __('ui.documents.types.'.$this->type);
    }

    public function trackLabel(): string
    {
        return __('ui.tax.tracks.'.$this->vat_track);
    }

    public function allocationLabel(): string
    {
        return match ($this->allocation_status) {
            self::ALLOCATION_PROVIDED => (string) $this->allocation_number,
            self::ALLOCATION_MISSING => __('ui.documents.allocation_missing'),
            default => __('ui.documents.allocation_not_required'),
        };
    }
}
