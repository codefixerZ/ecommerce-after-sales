<?php

namespace App\Jobs;

use App\Domains\Integrations\Shopify\ShopifyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncShopifyOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 120, 600];

    public function __construct(public readonly string $shopifyOrderId)
    {
        $this->onQueue('integrations');
    }

    public function handle(ShopifyService $shopifyService): void
    {
        $shopifyService->importOrder($this->shopifyOrderId);
    }
}
