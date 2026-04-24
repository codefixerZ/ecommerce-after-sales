<?php

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\PaymentStatus;
use App\Domains\Orders\Models\Customer;
use App\Domains\Orders\Models\Order;
use App\Events\OrderStatusUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

it('can update order status from created to paid', function () {
    Event::fake([OrderStatusUpdated::class]);

    $customer = Customer::factory()->create();
    $order = Order::factory()->for($customer)->create(['status' => OrderStatus::CREATED]);

    $response = $this->putJson("/api/v1/orders/{$order->id}/status", [
        'status'  => 'paid',
        'comment' => 'Payment received via Stripe',
    ]);

    $response->assertStatus(200)
        ->assertJsonPath('status.value', 'paid');

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'paid']);
    $this->assertDatabaseHas('order_status_histories', [
        'order_id'    => $order->id,
        'from_status' => 'created',
        'to_status'   => 'paid',
    ]);

    Event::assertDispatched(OrderStatusUpdated::class, fn ($event) =>
        $event->order->id === $order->id &&
        $event->newStatus === OrderStatus::PAID
    );
});

it('rejects invalid status transitions', function () {
    $customer = Customer::factory()->create();
    $order = Order::factory()->for($customer)->create(['status' => OrderStatus::CREATED]);

    $response = $this->putJson("/api/v1/orders/{$order->id}/status", [
        'status' => 'delivered',
    ]);

    $response->assertStatus(422)
        ->assertJsonPath('error', 'invalid_status_transition');
});

it('validates status field is required', function () {
    $customer = Customer::factory()->create();
    $order = Order::factory()->for($customer)->create();

    $response = $this->putJson("/api/v1/orders/{$order->id}/status", []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['status']);
});

it('validates status must be a valid enum value', function () {
    $customer = Customer::factory()->create();
    $order = Order::factory()->for($customer)->create();

    $response = $this->putJson("/api/v1/orders/{$order->id}/status", [
        'status' => 'flying',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['status']);
});

it('records tracking number when shipped', function () {
    Event::fake();

    $customer = Customer::factory()->create();
    $order = Order::factory()->for($customer)->create(['status' => OrderStatus::PAID]);

    // Transition to processing first
    $this->putJson("/api/v1/orders/{$order->id}/status", ['status' => 'processing']);

    $response = $this->putJson("/api/v1/orders/{$order->id}/status", [
        'status'          => 'shipped',
        'tracking_number' => 'DHL-123456789',
        'carrier'         => 'DHL',
    ]);

    $response->assertStatus(200);
    $this->assertDatabaseHas('orders', [
        'id'             => $order->id,
        'tracking_number'=> 'DHL-123456789',
        'carrier'        => 'DHL',
    ]);
});
