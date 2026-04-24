<?php

namespace App\Observers;

use App\Domains\Orders\Models\Order;
use App\Services\Search\OrderSearchService;
use Illuminate\Support\Facades\Log;

class OrderObserver
{
    public function __construct(private readonly OrderSearchService $searchService) {}

    public function saved(Order $order): void
    {
        try {
            $this->searchService->indexOrder($order);
        } catch (\Throwable $e) {
            Log::warning('Failed to index order after save', ['order_id' => $order->id]);
        }
    }

    public function deleted(Order $order): void
    {
        try {
            $this->searchService->deleteOrder($order->id);
        } catch (\Throwable $e) {
            Log::warning('Failed to delete order from index', ['order_id' => $order->id]);
        }
    }
}
