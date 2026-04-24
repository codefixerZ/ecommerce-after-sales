<?php

namespace App\Domains\Webhooks\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FailedWebhookRetry extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'webhook_delivery_id',
        'attempt_number',
        'response_status',
        'response_body',
        'error_message',
        'duration_ms',
        'attempted_at',
    ];

    protected function casts(): array
    {
        return [
            'duration_ms'  => 'decimal:2',
            'attempted_at' => 'datetime',
        ];
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(WebhookDelivery::class, 'webhook_delivery_id');
    }
}
