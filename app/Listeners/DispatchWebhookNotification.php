<?php

namespace App\Listeners;

use App\Events\OrderStatusUpdated;
use App\Domains\Webhooks\Services\WebhookDispatchService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class DispatchWebhookNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'webhooks';
    public int $tries = 1;

    public function __construct(
        private readonly WebhookDispatchService $dispatcher,
    ) {}

    public function handle(OrderStatusUpdated $event): void
    {
        $order = $event->order->load('customer', 'items');

        $payload = [
            'event'      => 'order.status_updated',
            'version'    => 'v1',
            'timestamp'  => now()->toIso8601String(),
            'data'       => [
                'order_id'        => $order->id,
                'order_number'    => $order->order_number,
                'previous_status' => $event->previousStatus->value,
                'new_status'      => $event->newStatus->value,
                'customer'        => [
                    'id'    => $order->customer->id,
                    'name'  => $order->customer->name,
                    'email' => $order->customer->email,
                ],
                'total_amount' => $order->total_amount,
                'currency'     => $order->currency,
            ],
        ];

        $this->dispatcher->dispatch('order.status_updated', $payload);

        Log::info('Webhook notification dispatched', [
            'order_id'  => $order->id,
            'event'     => 'order.status_updated',
        ]);
    }
}
