<?php

namespace App\Domains\Orders\Models;

use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected static function newFactory(): OrderItemFactory
    {
        return OrderItemFactory::new();
    }

    protected $fillable = [
        'order_id',
        'sku',
        'product_id',
        'name',
        'description',
        'quantity',
        'unit_price',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'subtotal',
        'options',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'unit_price'      => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_rate'        => 'decimal:2',
            'tax_amount'      => 'decimal:2',
            'subtotal'        => 'decimal:2',
            'options'         => 'array',
            'metadata'        => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function calculateSubtotal(): void
    {
        $lineTotal = $this->unit_price * $this->quantity - $this->discount_amount;
        $this->tax_amount = $lineTotal * ($this->tax_rate / 100);
        $this->subtotal = $lineTotal;
    }
}
