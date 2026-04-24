<?php

namespace Database\Factories;

use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    public function definition(): array
    {
        $qty   = $this->faker->numberBetween(1, 5);
        $price = $this->faker->randomFloat(2, 5, 200);
        $taxRate = 19.0;
        $lineTotal = $price * $qty;
        $taxAmount = round($lineTotal * ($taxRate / 100), 2);

        return [
            'order_id'       => Order::factory(),
            'sku'            => strtoupper($this->faker->bothify('PROD-####')),
            'name'           => $this->faker->words(3, true),
            'quantity'       => $qty,
            'unit_price'     => $price,
            'discount_amount'=> 0,
            'tax_rate'       => $taxRate,
            'tax_amount'     => $taxAmount,
            'subtotal'       => $lineTotal,
        ];
    }
}
