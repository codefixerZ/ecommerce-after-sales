<?php

namespace App\Domains\Webhooks\Models;

use App\Domains\Webhooks\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebhookDelivery extends Model
{
    protected $fillable = [
        'idempotency_key',
        'webhook_endpoint_id',
        'event_type',
        'payload',
        'status',
        'response_status',
        'response_body',
        'attempt_count',
        'max_attempts',
        'next_retry_at',
        'duration_ms',
        'request_headers',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'payload'         => 'array',
            'request_headers' => 'array',
            'status'          => DeliveryStatus::class,
            'next_retry_at'   => 'datetime',
            'duration_ms'     => 'decimal:2',
        ];
    }

    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(WebhookEndpoint::class, 'webhook_endpoint_id');
    }

    public function retries(): HasMany
    {
        return $this->hasMany(FailedWebhookRetry::class);
    }

    public function hasExhaustedRetries(): bool
    {
        return $this->attempt_count >= $this->max_attempts;
    }

    public function scopePending($query)
    {
        return $query->where('status', DeliveryStatus::PENDING);
    }

    public function scopeFailed($query)
    {
        return $query->where('status', DeliveryStatus::FAILED);
    }

    public function scopeNeedsRetry($query)
    {
        return $query->where('status', DeliveryStatus::RETRYING)
                     ->where('next_retry_at', '<=', now());
    }
}
