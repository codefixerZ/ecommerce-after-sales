<?php

namespace App\Domains\Integrations\Stripe;

use App\Domains\Integrations\Models\IntegrationLog;
use App\Domains\Orders\Enums\PaymentStatus;
use App\Domains\Orders\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class StripeService
{
    private string $secretKey;
    private string $webhookSecret;
    private string $baseUrl = 'https://api.stripe.com/v1';

    public function __construct()
    {
        $this->secretKey     = config('integrations.stripe.secret');
        $this->webhookSecret = config('integrations.stripe.webhook_secret');
    }

    public function createPaymentIntent(Order $order): array
    {
        $payload = [
            'amount'   => (int) round($order->total_amount * 100),
            'currency' => strtolower($order->currency),
            'metadata' => [
                'order_id'     => $order->id,
                'order_number' => $order->order_number,
            ],
        ];

        $start = microtime(true);

        try {
            $response = Http::asForm()
                ->withBasicAuth($this->secretKey, '')
                ->timeout(30)
                ->post("{$this->baseUrl}/payment_intents", $payload);

            $duration = round((microtime(true) - $start) * 1000, 2);
            $success  = $response->successful();

            $this->log([
                'integration'     => 'stripe',
                'action'          => 'create_payment_intent',
                'direction'       => 'outbound',
                'status'          => $success ? 'success' : 'failed',
                'request_payload' => $payload,
                'response_payload'=> $response->json(),
                'response_status' => $response->status(),
                'duration_ms'     => $duration,
                'subject_type'    => Order::class,
                'subject_id'      => $order->id,
            ]);

            if ($success) {
                $intent = $response->json();
                $order->update(['payment_intent_id' => $intent['id']]);
                return ['success' => true, 'client_secret' => $intent['client_secret'], 'payment_intent_id' => $intent['id']];
            }

            return ['success' => false, 'error' => $response->json('error.message')];

        } catch (\Throwable $e) {
            Log::error('Stripe PaymentIntent creation failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function handleWebhook(string $payload, string $signature): array
    {
        if (! $this->verifyWebhookSignature($payload, $signature)) {
            return ['valid' => false, 'error' => 'Invalid signature'];
        }

        $event = json_decode($payload, true);
        $type  = $event['type'] ?? 'unknown';

        Log::info('Stripe webhook received', ['type' => $type]);

        $this->log([
            'integration'      => 'stripe',
            'action'           => "webhook_{$type}",
            'direction'        => 'inbound',
            'status'           => 'success',
            'response_payload' => $event,
            'response_status'  => 200,
        ]);

        return match ($type) {
            'payment_intent.succeeded' => $this->handlePaymentSucceeded($event['data']['object']),
            'payment_intent.failed'    => $this->handlePaymentFailed($event['data']['object']),
            default                    => ['handled' => false, 'type' => $type],
        };
    }

    private function handlePaymentSucceeded(array $intent): array
    {
        $order = Order::where('payment_intent_id', $intent['id'])->first();

        if ($order) {
            $order->update(['payment_status' => PaymentStatus::PAID, 'paid_at' => now()]);
            Log::info('Payment succeeded for order', ['order_id' => $order->id]);
        }

        return ['handled' => true, 'type' => 'payment_intent.succeeded'];
    }

    private function handlePaymentFailed(array $intent): array
    {
        $order = Order::where('payment_intent_id', $intent['id'])->first();

        if ($order) {
            $order->update(['payment_status' => PaymentStatus::FAILED]);
        }

        return ['handled' => true, 'type' => 'payment_intent.failed'];
    }

    private function verifyWebhookSignature(string $payload, string $signature): bool
    {
        if (empty($this->webhookSecret)) {
            return true; // dev mode
        }

        $parts     = explode(',', $signature);
        $timestamp = '';
        $sig       = '';

        foreach ($parts as $part) {
            if (str_starts_with($part, 't=')) {
                $timestamp = substr($part, 2);
            }
            if (str_starts_with($part, 'v1=')) {
                $sig = substr($part, 3);
            }
        }

        $signedPayload = "{$timestamp}.{$payload}";
        $expected      = hash_hmac('sha256', $signedPayload, $this->webhookSecret);

        return hash_equals($expected, $sig);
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
