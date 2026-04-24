<?php

namespace App\Jobs;

use App\Domains\Webhooks\Models\WebhookDelivery;
use App\Domains\Webhooks\Services\WebhookDispatchService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessWebhookRetries implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct()
    {
        $this->onQueue('webhooks');
    }

    public function handle(WebhookDispatchService $dispatcher): void
    {
        $deliveries = WebhookDelivery::needsRetry()->with('endpoint')->get();

        Log::info('Processing webhook retries', ['count' => $deliveries->count()]);

        foreach ($deliveries as $delivery) {
            if (! $delivery->endpoint || ! $delivery->endpoint->is_active) {
                continue;
            }
            $dispatcher->send($delivery);
        }
    }
}
