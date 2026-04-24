<?php

namespace Database\Factories;

use App\Domains\Orders\Enums\FulfillmentStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\PaymentStatus;
use App\Domains\Orders\Models\Customer;
use App\Domains\Orders\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $subtotal = $this->faker->randomFloat(2, 20, 500);
        $tax      = round($subtotal * 0.19, 2);
        $shipping = $this->faker->randomFloat(2, 0, 20);
        $total    = $subtotal + $tax + $shipping;

        return [
            'customer_id'        => Customer::factory(),
            'status'             => OrderStatus::CREATED,
            'payment_status'     => PaymentStatus::PENDING,
            'fulfillment_status' => FulfillmentStatus::UNFULFILLED,
            'subtotal'           => $subtotal,
            'tax_amount'         => $tax,
            'shipping_amount'    => $shipping,
            'discount_amount'    => 0,
            'total_amount'       => $total,
            'currency'           => 'EUR',
            'source'             => 'api',
        ];
    }

    public function paid(): static
    {
        return $this->state([
            'status'         => OrderStatus::PAID,
            'payment_status' => PaymentStatus::PAID,
            'paid_at'        => now(),
        ]);
    }

    public function shipped(): static
    {
        return $this->state([
            'status'          => OrderStatus::SHIPPED,
            'payment_status'  => PaymentStatus::PAID,
            'tracking_number' => 'DHL-' . fake()->numerify('#########'),
            'carrier'         => 'DHL',
            'shipped_at'      => now(),
        ]);
    }

    public function delivered(): static
    {
        return $this->state([
            'status'        => OrderStatus::DELIVERED,
            'payment_status'=> PaymentStatus::PAID,
            'delivered_at'  => now(),
        ]);
    }
}
