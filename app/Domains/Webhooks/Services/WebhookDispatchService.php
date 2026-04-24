<?php

namespace App\Domains\Webhooks\Services;

use App\Domains\Webhooks\Enums\DeliveryStatus;
use App\Domains\Webhooks\Models\FailedWebhookRetry;
use App\Domains\Webhooks\Models\WebhookDelivery;
use App\Domains\Webhooks\Models\WebhookEndpoint;
use App\Events\WebhookDeliveryFailed;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WebhookDispatchService
{
    public function dispatch(string $eventType, array $payload): void
    {
        $endpoints = WebhookEndpoint::subscribedTo($eventType)->get();

        foreach ($endpoints as $endpoint) {
            $this->deliverToEndpoint($endpoint, $eventType, $payload);
        }
    }

    public function deliverToEndpoint(
        WebhookEndpoint $endpoint,
        string $eventType,
        array $payload,
    ): WebhookDelivery {
        $idempotencyKey = $this->generateIdempotencyKey($endpoint->id, $eventType, $payload);

        $existing = WebhookDelivery::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            Log::info('Webhook delivery skipped (idempotent)', ['idempotency_key' => $idempotencyKey]);
            return $existing;
        }

        $delivery = WebhookDelivery::create([
            'idempotency_key'    => $idempotencyKey,
            'webhook_endpoint_id'=> $endpoint->id,
            'event_type'         => $eventType,
            'payload'            => $payload,
            'status'             => DeliveryStatus::PENDING,
            'max_attempts'       => $endpoint->max_retries,
        ]);

        $this->send($delivery, $endpoint);

        return $delivery;
    }

    public function send(WebhookDelivery $delivery, ?WebhookEndpoint $endpoint = null): void
    {
        $endpoint = $endpoint ?? $delivery->endpoint;

        $body = json_encode($delivery->payload);
        $signature = $this->generateSignature($body, $endpoint->secret);

        $headers = array_merge([
            'Content-Type'        => 'application/json',
            'X-Webhook-Event'     => $delivery->event_type,
            'X-Webhook-Signature' => $signature,
            'X-Webhook-Id'        => (string) $delivery->id,
            'X-Idempotency-Key'   => $delivery->idempotency_key,
        ], $endpoint->headers ?? []);

        $delivery->increment('attempt_count');

        $startTime = microtime(true);

        try {
            $response = Http::withHeaders($headers)
                ->timeout($endpoint->timeout_seconds)
                ->post($endpoint->url, $delivery->payload);

            $durationMs = round((microtime(true) - $startTime) * 1000, 2);

            if ($response->successful()) {
                $delivery->update([
                    'status'          => DeliveryStatus::SUCCESS,
                    'response_status' => $response->status(),
                    'response_body'   => substr($response->body(), 0, 2000),
                    'duration_ms'     => $durationMs,
                    'error_message'   => null,
                ]);

                $endpoint->update(['last_triggered_at' => now()]);

                Log::info('Webhook delivered successfully', [
                    'delivery_id' => $delivery->id,
                    'endpoint'    => $endpoint->url,
                    'status'      => $response->status(),
                ]);
            } else {
                $this->handleFailure(
                    $delivery,
                    $endpoint,
                    $response->status(),
                    $response->body(),
                    "HTTP {$response->status()}",
                    $durationMs,
                );
            }
        } catch (\Throwable $e) {
            $durationMs = round((microtime(true) - $startTime) * 1000, 2);
            $this->handleFailure($delivery, $endpoint, null, null, $e->getMessage(), $durationMs);
        }
    }

    public function retry(WebhookDelivery $delivery): void
    {
        if ($delivery->hasExhaustedRetries()) {
            $delivery->update(['status' => DeliveryStatus::FAILED]);
            event(new WebhookDeliveryFailed($delivery, 'Max retries exhausted'));
            return;
        }

        $delivery->update([
            'status'         => DeliveryStatus::RETRYING,
            'next_retry_at'  => $this->calculateNextRetry($delivery->attempt_count),
        ]);
    }

    private function handleFailure(
        WebhookDelivery $delivery,
        WebhookEndpoint $endpoint,
        ?int $responseStatus,
        ?string $responseBody,
        string $errorMessage,
        float $durationMs,
    ): void {
        FailedWebhookRetry::create([
            'webhook_delivery_id' => $delivery->id,
            'attempt_number'      => $delivery->attempt_count,
            'response_status'     => $responseStatus,
            'response_body'       => $responseBody ? substr($responseBody, 0, 2000) : null,
            'error_message'       => $errorMessage,
            'duration_ms'         => $durationMs,
        ]);

        $delivery->update([
            'response_status' => $responseStatus,
            'response_body'   => $responseBody ? substr($responseBody, 0, 2000) : null,
            'error_message'   => $errorMessage,
            'duration_ms'     => $durationMs,
        ]);

        Log::warning('Webhook delivery failed', [
            'delivery_id' => $delivery->id,
            'endpoint'    => $endpoint->url,
            'error'       => $errorMessage,
            'attempt'     => $delivery->attempt_count,
        ]);

        $this->retry($delivery);
    }

    private function generateSignature(string $payload, string $secret): string
    {
        return 'sha256=' . hash_hmac('sha256', $payload, $secret);
    }

    private function generateIdempotencyKey(int $endpointId, string $eventType, array $payload): string
    {
        return hash('sha256', $endpointId . $eventType . json_encode($payload));
    }

    private function calculateNextRetry(int $attemptCount): \Carbon\Carbon
    {
        // Exponential backoff: 1m, 5m, 30m, 2h, 8h
        $delays = [60, 300, 1800, 7200, 28800];
        $delay = $delays[min($attemptCount - 1, count($delays) - 1)];
        return now()->addSeconds($delay);
    }

    public static function verifySignature(string $payload, string $signature, string $secret): bool
    {
        $expected = 'sha256=' . hash_hmac('sha256', $payload, $secret);
        return hash_equals($expected, $signature);
    }
}
