<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WebhookEndpointResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'name'                => $this->name,
            'url'                 => $this->url,
            'events'              => $this->events,
            'is_active'           => $this->is_active,
            'timeout_seconds'     => $this->timeout_seconds,
            'max_retries'         => $this->max_retries,
            'api_version'         => $this->api_version,
            'deliveries_count'    => $this->when(isset($this->deliveries_count), $this->deliveries_count),
            'last_triggered_at'   => $this->last_triggered_at?->toIso8601String(),
            'created_at'          => $this->created_at?->toIso8601String(),
        ];
    }
}
