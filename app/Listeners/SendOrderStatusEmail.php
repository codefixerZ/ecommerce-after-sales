<?php

namespace App\Listeners;

use App\Events\OrderStatusUpdated;
use App\Domains\Notifications\Mail\OrderStatusChangedMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendOrderStatusEmail implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'notifications';
    public int $tries = 3;
    public int $backoff = 60;

    public function handle(OrderStatusUpdated $event): void
    {
        $order = $event->order->load('customer');

        try {
            Mail::to($order->customer->email)
                ->send(new OrderStatusChangedMail($order, $event->previousStatus, $event->newStatus));

            Log::info('Order status email sent', [
                'order_id'     => $order->id,
                'order_number' => $order->order_number,
                'to_status'    => $event->newStatus->value,
                'email'        => $order->customer->email,
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to send order status email', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);
            $this->fail($e);
        }
    }
}
