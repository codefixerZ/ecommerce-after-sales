<?php

namespace App\Domains\Orders\Models;

use App\Domains\Orders\Enums\FulfillmentStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\PaymentStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Tags\HasTags;

class Order extends Model
{
    use HasFactory, SoftDeletes, LogsActivity, HasTags;

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }

    protected $fillable = [
        'order_number',
        'external_id',
        'customer_id',
        'status',
        'payment_status',
        'fulfillment_status',
        'subtotal',
        'tax_amount',
        'shipping_amount',
        'discount_amount',
        'total_amount',
        'currency',
        'shipping_address',
        'tracking_number',
        'carrier',
        'payment_intent_id',
        'source',
        'notes',
        'internal_notes',
        'metadata',
        'paid_at',
        'shipped_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'status'             => OrderStatus::class,
            'payment_status'     => PaymentStatus::class,
            'fulfillment_status' => FulfillmentStatus::class,
            'shipping_address'   => 'array',
            'metadata'           => 'array',
            'subtotal'           => 'decimal:2',
            'tax_amount'         => 'decimal:2',
            'shipping_amount'    => 'decimal:2',
            'discount_amount'    => 'decimal:2',
            'total_amount'       => 'decimal:2',
            'paid_at'            => 'datetime',
            'shipped_at'         => 'datetime',
            'delivered_at'       => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Order $order) {
            if (empty($order->order_number)) {
                $order->order_number = static::generateOrderNumber();
            }
        });
    }

    public static function generateOrderNumber(): string
    {
        return 'ORD-' . strtoupper(substr(uniqid(), -8)) . '-' . now()->format('ymd');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderByDesc('created_at');
    }

    public function escalations(): HasMany
    {
        return $this->hasMany(OrderEscalation::class)->orderByDesc('created_at');
    }

    public function scopeByStatus($query, OrderStatus|string $status)
    {
        $value = $status instanceof OrderStatus ? $status->value : $status;
        return $query->where('status', $value);
    }

    public function scopeForCustomer($query, int $customerId)
    {
        return $query->where('customer_id', $customerId);
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('order_number', 'like', "%{$term}%")
              ->orWhere('tracking_number', 'like', "%{$term}%")
              ->orWhere('external_id', 'like', "%{$term}%");
        });
    }

    public function canTransitionTo(OrderStatus $newStatus): bool
    {
        return $this->status->canTransitionTo($newStatus);
    }

    public function recalculateTotals(): void
    {
        $this->subtotal = $this->items->sum('subtotal');
        $this->tax_amount = $this->items->sum('tax_amount');
        $this->total_amount = $this->subtotal + $this->tax_amount + $this->shipping_amount - $this->discount_amount;
    }
}
