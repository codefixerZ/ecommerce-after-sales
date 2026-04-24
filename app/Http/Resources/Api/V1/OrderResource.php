<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'order_number'       => $this->order_number,
            'external_id'        => $this->external_id,
            'status'             => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'color' => $this->status->color(),
            ],
            'payment_status'     => [
                'value' => $this->payment_status->value,
                'label' => $this->payment_status->label(),
            ],
            'fulfillment_status' => [
                'value' => $this->fulfillment_status->value,
                'label' => $this->fulfillment_status->label(),
            ],
            'customer'           => $this->whenLoaded('customer', fn () => [
                'id'    => $this->customer->id,
                'name'  => $this->customer->name,
                'email' => $this->customer->email,
                'phone' => $this->customer->phone,
            ]),
            'items'              => OrderItemResource::collection($this->whenLoaded('items')),
            'financials'         => [
                'subtotal'        => $this->subtotal,
                'tax_amount'      => $this->tax_amount,
                'shipping_amount' => $this->shipping_amount,
                'discount_amount' => $this->discount_amount,
                'total_amount'    => $this->total_amount,
                'currency'        => $this->currency,
            ],
            'shipping'           => [
                'address'         => $this->shipping_address,
                'tracking_number' => $this->tracking_number,
                'carrier'         => $this->carrier,
            ],
            'source'             => $this->source,
            'notes'              => $this->notes,
            'status_history'     => OrderStatusHistoryResource::collection($this->whenLoaded('statusHistories')),
            'allowed_transitions'=> array_map(
                fn ($s) => $s->value,
                $this->status->allowedTransitions()
            ),
            'timestamps'         => [
                'created_at'   => $this->created_at?->toIso8601String(),
                'paid_at'      => $this->paid_at?->toIso8601String(),
                'shipped_at'   => $this->shipped_at?->toIso8601String(),
                'delivered_at' => $this->delivered_at?->toIso8601String(),
                'updated_at'   => $this->updated_at?->toIso8601String(),
            ],
        ];
    }
}
