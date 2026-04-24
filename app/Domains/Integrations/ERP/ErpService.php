<?php

namespace App\Domains\Integrations\ERP;

use App\Domains\Integrations\Models\IntegrationLog;
use App\Domains\Orders\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ErpService
{
    private string $baseUrl;
    private string $apiKey;

    public function __construct()
    {
        $this->baseUrl = config('integrations.erp.base_url');
        $this->apiKey  = config('integrations.erp.api_key');
    }

    public function syncOrder(Order $order): array
    {
        $payload = $this->buildOrderPayload($order);
        $start   = microtime(true);

        try {
            // Mock HTTP call — replace with real ERP endpoint
            $response = Http::withHeaders([
                'AuthenticationToken' => $this->apiKey,
                'Content-Type'        => 'application/json',
            ])->timeout(30)->post("{$this->baseUrl}/salesOrder", $payload);

            $duration = round((microtime(true) - $start) * 1000, 2);
            $success  = $response->successful();

            $this->log([
                'integration'        => 'erp',
                'action'             => 'sync_order',
                'external_reference' => $order->order_number,
                'direction'          => 'outbound',
                'status'             => $success ? 'success' : 'failed',
                'request_payload'    => $payload,
                'response_payload'   => $response->json(),
                'response_status'    => $response->status(),
                'duration_ms'        => $duration,
                'subject_type'       => Order::class,
                'subject_id'         => $order->id,
            ]);

            if ($success) {
                $erpId = $response->json('id') ?? 'mock-erp-' . $order->id;
                $order->update(['external_id' => $erpId]);
                return ['success' => true, 'erp_id' => $erpId];
            }

            Log::warning('ERP sync failed', ['order_id' => $order->id, 'status' => $response->status()]);
            return ['success' => false, 'error' => $response->body()];

        } catch (\Throwable $e) {
            $duration = round((microtime(true) - $start) * 1000, 2);

            $this->log([
                'integration'     => 'erp',
                'action'          => 'sync_order',
                'direction'       => 'outbound',
                'status'          => 'failed',
                'request_payload' => $payload,
                'error_message'   => $e->getMessage(),
                'duration_ms'     => $duration,
                'subject_type'    => Order::class,
                'subject_id'      => $order->id,
            ]);

            throw $e;
        }
    }

    public function fetchProducts(int $page = 1, int $perPage = 50): array
    {
        $start = microtime(true);

        try {
            $response = Http::withHeaders(['AuthenticationToken' => $this->apiKey])
                ->timeout(30)
                ->get("{$this->baseUrl}/article", [
                    'pageSize'   => $perPage,
                    'pageNumber' => $page - 1,
                ]);

            $duration = round((microtime(true) - $start) * 1000, 2);

            $this->log([
                'integration'      => 'erp',
                'action'           => 'fetch_products',
                'direction'        => 'inbound',
                'status'           => $response->successful() ? 'success' : 'failed',
                'response_payload' => $response->json(),
                'response_status'  => $response->status(),
                'duration_ms'      => $duration,
            ]);

            return $response->json('results') ?? [];

        } catch (\Throwable $e) {
            Log::error('ERP fetch products failed', ['error' => $e->getMessage()]);
            return [];
        }
    }

    private function buildOrderPayload(Order $order): array
    {
        return [
            'orderNumber'  => $order->order_number,
            'orderDate'    => $order->created_at->toIso8601String(),
            'customer'     => [
                'email' => $order->customer->email,
                'name'  => $order->customer->name,
            ],
            'orderItems'   => $order->items->map(fn ($item) => [
                'articleNumber' => $item->sku,
                'name'          => $item->name,
                'quantity'      => $item->quantity,
                'unitPrice'     => $item->unit_price,
            ])->toArray(),
            'totalGrossAmount' => $order->total_amount,
            'currency'         => $order->currency,
        ];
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
