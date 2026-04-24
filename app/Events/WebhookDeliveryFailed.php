<?php

namespace App\Events;

use App\Domains\Webhooks\Models\WebhookDelivery;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WebhookDeliveryFailed
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly WebhookDelivery $delivery,
        public readonly string $reason,
    ) {}
}
