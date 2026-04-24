<?php

namespace App\Console\Commands;

use App\Services\Search\OrderSearchService;
use App\Domains\Orders\Models\Order;
use Illuminate\Console\Command;

class ElasticsearchSetup extends Command
{
    protected $signature = 'elasticsearch:setup {--reindex : Reindex all orders}';
    protected $description = 'Create Elasticsearch index and optionally reindex all orders';

    public function handle(OrderSearchService $searchService): int
    {
        $this->info('Creating Elasticsearch index...');
        $searchService->createIndex();
        $this->info('Index created successfully.');

        if ($this->option('reindex')) {
            $this->info('Reindexing all orders...');
            $count = 0;

            Order::with('customer', 'items')->chunk(100, function ($orders) use ($searchService, &$count) {
                foreach ($orders as $order) {
                    $searchService->indexOrder($order);
                    $count++;
                }
                $this->output->write(".");
            });

            $this->newLine();
            $this->info("Reindexed {$count} orders.");
        }

        return self::SUCCESS;
    }
}
