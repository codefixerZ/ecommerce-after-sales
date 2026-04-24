<?php

namespace App\Domains\Webhooks\Models;

use Database\Factories\WebhookEndpointFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WebhookEndpoint extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory(): WebhookEndpointFactory
    {
        return WebhookEndpointFactory::new();
    }

    protected $fillable = [
        'name',
        'url',
        'secret',
        'events',
        'is_active',
        'timeout_seconds',
        'max_retries',
        'api_version',
        'headers',
        'metadata',
        'last_triggered_at',
    ];

    protected function casts(): array
    {
        return [
            'events'             => 'array',
            'headers'            => 'array',
            'metadata'           => 'array',
            'is_active'          => 'boolean',
            'last_triggered_at'  => 'datetime',
        ];
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    public function subscribesTo(string $eventType): bool
    {
        return in_array($eventType, $this->events ?? []) || in_array('*', $this->events ?? []);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSubscribedTo($query, string $eventType)
    {
        return $query->active()->where(function ($q) use ($eventType) {
            $q->whereJsonContains('events', $eventType)
              ->orWhereJsonContains('events', '*');
        });
    }
}
