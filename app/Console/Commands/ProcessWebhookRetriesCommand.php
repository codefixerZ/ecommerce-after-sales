<?php

namespace App\Console\Commands;

use App\Jobs\ProcessWebhookRetries;
use Illuminate\Console\Command;

class ProcessWebhookRetriesCommand extends Command
{
    protected $signature = 'webhooks:process-retries';
    protected $description = 'Dispatch failed webhook retries that are due';

    public function handle(): int
    {
        ProcessWebhookRetries::dispatch();
        $this->info('Webhook retry job dispatched.');
        return self::SUCCESS;
    }
}
