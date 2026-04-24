<?php

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\PaymentStatus;
use App\Domains\Orders\Models\Customer;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\OrderService;
use App\Domains\Orders\DTOs\CreateOrderDTO;
use App\Events\OrderCreated;
use App\Events\OrderStatusUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->customer = Customer::factory()->create();
});

it('can create an order via API', function () {
    Event::fake([OrderCreated::class]);

    $response = $this->postJson('/api/v1/orders', [
        'customer_id' => $this->customer->id,
        'currency'    => 'EUR',
        'items'       => [
            [
                'sku'        => 'PROD-001',
                'name'       => 'Test Product',
                'quantity'   => 2,
                'unit_price' => 49.99,
                'tax_rate'   => 19,
            ],
        ],
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('status.value', 'created')
        ->assertJsonPath('financials.currency', 'EUR')
        ->assertJsonStructure([
            'id', 'order_number', 'status', 'financials', 'customer', 'items',
        ]);

    Event::assertDispatched(OrderCreated::class);

    $this->assertDatabaseHas('orders', [
        'customer_id' => $this->customer->id,
        'status'      => 'created',
    ]);
});

it('validates required fields when creating an order', function () {
    $response = $this->postJson('/api/v1/orders', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['customer_id', 'items']);
});

it('validates that customer exists', function () {
    $response = $this->postJson('/api/v1/orders', [
        'customer_id' => 99999,
        'items'       => [['sku' => 'A', 'name' => 'B', 'quantity' => 1, 'unit_price' => 10]],
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['customer_id']);
});

it('can fetch an order', function () {
    $order = Order::factory()
        ->for($this->customer)
        ->hasItems(2)
        ->create();

    $response = $this->getJson("/api/v1/orders/{$order->id}");

    $response->assertStatus(200)
        ->assertJsonPath('id', $order->id)
        ->assertJsonPath('order_number', $order->order_number);
});

it('returns 404 for non-existent order', function () {
    $response = $this->getJson('/api/v1/orders/99999');
    $response->assertStatus(404);
});

it('can list orders with pagination', function () {
    Order::factory()->for($this->customer)->count(5)->create();

    $response = $this->getJson('/api/v1/orders?per_page=3');

    $response->assertStatus(200)
        ->assertJsonStructure(['data', 'meta', 'links'])
        ->assertJsonPath('meta.per_page', 3);
});

it('can filter orders by status', function () {
    Order::factory()->for($this->customer)->create(['status' => OrderStatus::CREATED]);
    Order::factory()->for($this->customer)->create(['status' => OrderStatus::SHIPPED]);

    $response = $this->getJson('/api/v1/orders?filter[status]=shipped');

    $response->assertStatus(200);
    collect($response->json('data'))->each(fn ($o) =>
        expect($o['status']['value'])->toBe('shipped')
    );
});
