<?php

namespace App\Listeners;

use App\Events\OrderCreated;
use App\Domains\Integrations\ERP\ErpService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SyncOrderToErp implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'integrations';
    public int $tries = 3;
    public int $backoff = 120;

    public function __construct(
        private readonly ErpService $erpService,
    ) {}

    public function handle(OrderCreated $event): void
    {
        try {
            $this->erpService->syncOrder($event->order);

            Log::info('Order synced to ERP', [
                'order_id'     => $event->order->id,
                'order_number' => $event->order->order_number,
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to sync order to ERP', [
                'order_id' => $event->order->id,
                'error'    => $e->getMessage(),
            ]);
            $this->release(120);
        }
    }
}
