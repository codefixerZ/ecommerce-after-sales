<?php

use App\Domains\Webhooks\Enums\DeliveryStatus;
use App\Domains\Webhooks\Models\WebhookDelivery;
use App\Domains\Webhooks\Models\WebhookEndpoint;
use App\Domains\Webhooks\Services\WebhookDispatchService;
use App\Domains\Orders\Models\Customer;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Enums\OrderStatus;
use App\Events\OrderStatusUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('can register a webhook endpoint', function () {
    $response = $this->postJson('/api/v1/webhooks', [
        'name'   => 'My Integration',
        'url'    => 'https://my-service.example.com/webhook',
        'events' => ['order.status_updated', 'order.created'],
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.name', 'My Integration')
        ->assertJsonStructure(['data', 'secret', 'message']);

    $this->assertDatabaseHas('webhook_endpoints', [
        'name' => 'My Integration',
        'url'  => 'https://my-service.example.com/webhook',
    ]);
});

it('can list webhook endpoints', function () {
    WebhookEndpoint::factory()->count(3)->create();

    $response = $this->getJson('/api/v1/webhooks');

    $response->assertStatus(200)
        ->assertJsonStructure(['data', 'meta']);
});

it('dispatches webhook when order status updated', function () {
    Http::fake(['*' => Http::response(['ok' => true], 200)]);

    $endpoint = WebhookEndpoint::factory()->create([
        'events'    => ['order.status_updated'],
        'is_active' => true,
    ]);

    $customer = Customer::factory()->create();
    $order = Order::factory()->for($customer)->hasItems(1)->create([
        'status' => OrderStatus::CREATED,
    ]);

    $dispatcher = app(WebhookDispatchService::class);
    $dispatcher->dispatch('order.status_updated', [
        'event'        => 'order.status_updated',
        'order_id'     => $order->id,
        'order_number' => $order->order_number,
        'new_status'   => 'paid',
    ]);

    $this->assertDatabaseHas('webhook_deliveries', [
        'webhook_endpoint_id' => $endpoint->id,
        'event_type'          => 'order.status_updated',
        'status'              => DeliveryStatus::SUCCESS->value,
    ]);
});

it('records failed webhook delivery', function () {
    Http::fake(['*' => Http::response('Server Error', 500)]);

    $endpoint = WebhookEndpoint::factory()->create([
        'events'      => ['order.status_updated'],
        'is_active'   => true,
        'max_retries' => 1,
    ]);

    $dispatcher = app(WebhookDispatchService::class);
    $dispatcher->dispatch('order.status_updated', ['test' => true]);

    $delivery = WebhookDelivery::where('webhook_endpoint_id', $endpoint->id)->first();
    expect($delivery)->not->toBeNull();
    expect($delivery->response_status)->toBe(500);
});

it('prevents duplicate webhook delivery via idempotency', function () {
    Http::fake(['*' => Http::response(['ok' => true], 200)]);

    $endpoint = WebhookEndpoint::factory()->create([
        'events' => ['order.status_updated'],
    ]);

    $payload = ['event' => 'order.status_updated', 'order_id' => 1];

    $dispatcher = app(WebhookDispatchService::class);
    $dispatcher->dispatch('order.status_updated', $payload);
    $dispatcher->dispatch('order.status_updated', $payload);

    expect(WebhookDelivery::where('webhook_endpoint_id', $endpoint->id)->count())->toBe(1);
});

it('verifies webhook signature correctly', function () {
    $secret  = 'test-secret-123';
    $payload = json_encode(['event' => 'test', 'order_id' => 42]);
    $signature = 'sha256=' . hash_hmac('sha256', $payload, $secret);

    expect(WebhookDispatchService::verifySignature($payload, $signature, $secret))->toBeTrue();
    expect(WebhookDispatchService::verifySignature($payload, 'sha256=bad', $secret))->toBeFalse();
});
