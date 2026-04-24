<?php

namespace App\Domains\Integrations\Shopify;

use App\Domains\Integrations\Models\IntegrationLog;
use App\Domains\Orders\DTOs\CreateOrderDTO;
use App\Domains\Orders\Models\Customer;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\OrderService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ShopifyService
{
    private string $storeUrl;
    private string $apiKey;
    private string $apiSecret;
    private string $apiVersion;

    public function __construct(private readonly OrderService $orderService)
    {
        $this->storeUrl   = config('integrations.shopify.store_url');
        $this->apiKey     = config('integrations.shopify.api_key');
        $this->apiSecret  = config('integrations.shopify.api_secret');
        $this->apiVersion = config('integrations.shopify.api_version');
    }

    public function importOrder(string $shopifyOrderId): ?Order
    {
        $start = microtime(true);

        try {
            $response = Http::withBasicAuth($this->apiKey, $this->apiSecret)
                ->timeout(30)
                ->get("{$this->storeUrl}/admin/api/{$this->apiVersion}/orders/{$shopifyOrderId}.json");

            $duration = round((microtime(true) - $start) * 1000, 2);

            if (! $response->successful()) {
                $this->log([
                    'integration'        => 'shopify',
                    'action'             => 'import_order',
                    'external_reference' => $shopifyOrderId,
                    'direction'          => 'inbound',
                    'status'             => 'failed',
                    'response_status'    => $response->status(),
                    'error_message'      => $response->body(),
                    'duration_ms'        => $duration,
                ]);
                return null;
            }

            $shopifyOrder = $response->json('order');
            $order = $this->mapShopifyOrderToLocal($shopifyOrder);

            $this->log([
                'integration'        => 'shopify',
                'action'             => 'import_order',
                'external_reference' => $shopifyOrderId,
                'direction'          => 'inbound',
                'status'             => 'success',
                'response_payload'   => $shopifyOrder,
                'response_status'    => 200,
                'duration_ms'        => $duration,
                'subject_type'       => Order::class,
                'subject_id'         => $order->id,
            ]);

            return $order;

        } catch (\Throwable $e) {
            Log::error('Shopify order import failed', [
                'shopify_order_id' => $shopifyOrderId,
                'error'            => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function pullRecentOrders(int $limit = 50): array
    {
        $response = Http::withBasicAuth($this->apiKey, $this->apiSecret)
            ->timeout(30)
            ->get("{$this->storeUrl}/admin/api/{$this->apiVersion}/orders.json", [
                'status' => 'any',
                'limit'  => $limit,
            ]);

        return $response->json('orders') ?? [];
    }

    public function syncFulfillmentStatus(Order $order): bool
    {
        if (! $order->external_id) {
            return false;
        }

        $payload = [
            'fulfillment' => [
                'location_id'     => config('integrations.shopify.location_id'),
                'tracking_number' => $order->tracking_number,
                'tracking_company'=> $order->carrier,
                'notify_customer' => true,
            ],
        ];

        $response = Http::withBasicAuth($this->apiKey, $this->apiSecret)
            ->timeout(30)
            ->post("{$this->storeUrl}/admin/api/{$this->apiVersion}/orders/{$order->external_id}/fulfillments.json", $payload);

        $this->log([
            'integration'        => 'shopify',
            'action'             => 'sync_fulfillment',
            'external_reference' => $order->external_id,
            'direction'          => 'outbound',
            'status'             => $response->successful() ? 'success' : 'failed',
            'request_payload'    => $payload,
            'response_status'    => $response->status(),
            'subject_type'       => Order::class,
            'subject_id'         => $order->id,
        ]);

        return $response->successful();
    }

    private function mapShopifyOrderToLocal(array $shopifyOrder): Order
    {
        $customer = Customer::firstOrCreate(
            ['email' => $shopifyOrder['email']],
            [
                'name'   => "{$shopifyOrder['customer']['first_name']} {$shopifyOrder['customer']['last_name']}",
                'phone'  => $shopifyOrder['phone'] ?? null,
                'source' => 'shopify',
            ]
        );

        $dto = CreateOrderDTO::fromArray([
            'customer_id'     => $customer->id,
            'currency'        => $shopifyOrder['currency'],
            'shipping_amount' => $shopifyOrder['total_shipping_price_set']['presentment_money']['amount'] ?? 0,
            'source'          => 'shopify',
            'items'           => array_map(fn ($lineItem) => [
                'sku'        => $lineItem['sku'] ?? 'SHOPIFY-' . $lineItem['id'],
                'product_id' => (string) $lineItem['product_id'],
                'name'       => $lineItem['name'],
                'quantity'   => $lineItem['quantity'],
                'unit_price' => $lineItem['price'],
                'tax_rate'   => 0,
            ], $shopifyOrder['line_items']),
        ]);

        $order = $this->orderService->createOrder($dto);
        $order->update(['external_id' => (string) $shopifyOrder['id']]);

        return $order;
    }

    private function log(array $data): void
    {
        try {
            IntegrationLog::create($data);
        } catch (\Throwable $e) {
            Log::error('Failed to write integration log', ['error' => $e->getMessage()]);
        }
    }
}
