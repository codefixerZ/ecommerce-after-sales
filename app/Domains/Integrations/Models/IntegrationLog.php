<?php

namespace App\Domains\Integrations\Models;

use Illuminate\Database\Eloquent\Model;

class IntegrationLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'integration',
        'action',
        'external_reference',
        'direction',
        'status',
        'request_payload',
        'response_payload',
        'response_status',
        'error_message',
        'duration_ms',
        'subject_type',
        'subject_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'request_payload'  => 'array',
            'response_payload' => 'array',
            'duration_ms'      => 'decimal:2',
            'metadata'         => 'array',
            'created_at'       => 'datetime',
        ];
    }

    public function subject()
    {
        return $this->morphTo();
    }

    public function scopeForIntegration($query, string $integration)
    {
        return $query->where('integration', $integration);
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }
}
