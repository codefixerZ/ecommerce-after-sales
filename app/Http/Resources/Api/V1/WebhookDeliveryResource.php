<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WebhookDeliveryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'idempotency_key'  => $this->idempotency_key,
            'event_type'       => $this->event_type,
            'status'           => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
            'response_status'  => $this->response_status,
            'attempt_count'    => $this->attempt_count,
            'max_attempts'     => $this->max_attempts,
            'duration_ms'      => $this->duration_ms,
            'error_message'    => $this->error_message,
            'next_retry_at'    => $this->next_retry_at?->toIso8601String(),
            'created_at'       => $this->created_at?->toIso8601String(),
        ];
    }
}
