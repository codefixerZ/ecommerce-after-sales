<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'sku'             => $this->sku,
            'product_id'      => $this->product_id,
            'name'            => $this->name,
            'description'     => $this->description,
            'quantity'        => $this->quantity,
            'unit_price'      => $this->unit_price,
            'discount_amount' => $this->discount_amount,
            'tax_rate'        => $this->tax_rate,
            'tax_amount'      => $this->tax_amount,
            'subtotal'        => $this->subtotal,
            'options'         => $this->options,
        ];
    }
}
