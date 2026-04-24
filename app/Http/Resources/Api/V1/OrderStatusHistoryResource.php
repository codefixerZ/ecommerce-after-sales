<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderStatusHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'from_status'  => $this->from_status,
            'to_status'    => $this->to_status,
            'triggered_by' => $this->triggerd_by,
            'comment'      => $this->comment,
            'created_at'   => $this->created_at?->toIso8601String(),
        ];
    }
}
