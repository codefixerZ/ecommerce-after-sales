<?php

namespace App\Jobs;

use App\Domains\Integrations\ERP\ErpService;
use App\Domains\Orders\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncOrderToErpJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [60, 300, 900];

    public function __construct(public readonly Order $order)
    {
        $this->onQueue('integrations');
    }

    public function handle(ErpService $erpService): void
    {
        $erpService->syncOrder($this->order);
    }

    public function failed(\Throwable $exception): void
    {
        \Log::error('ERP sync job failed permanently', [
            'order_id' => $this->order->id,
            'error'    => $exception->getMessage(),
        ]);
    }
}
