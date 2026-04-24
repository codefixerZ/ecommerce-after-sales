<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @OA\Schema(
 *   schema="CreateOrderRequest",
 *   required={"customer_id", "items"},
 *   @OA\Property(property="customer_id", type="integer"),
 *   @OA\Property(property="currency", type="string", example="EUR"),
 *   @OA\Property(property="shipping_amount", type="number"),
 *   @OA\Property(property="items", type="array", @OA\Items(
 *     @OA\Property(property="sku", type="string"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="quantity", type="integer"),
 *     @OA\Property(property="unit_price", type="number"),
 *   ))
 * )
 */
class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id'          => 'required|integer|exists:customers,id',
            'currency'             => 'nullable|string|size:3',
            'shipping_amount'      => 'nullable|numeric|min:0',
            'discount_amount'      => 'nullable|numeric|min:0',
            'shipping_address'     => 'nullable|array',
            'notes'                => 'nullable|string|max:1000',
            'source'               => 'nullable|in:manual,shopify,erp,api',
            'metadata'             => 'nullable|array',
            'items'                => 'required|array|min:1',
            'items.*.sku'          => 'required|string|max:100',
            'items.*.product_id'   => 'nullable|string',
            'items.*.name'         => 'required|string|max:255',
            'items.*.description'  => 'nullable|string',
            'items.*.quantity'     => 'required|integer|min:1',
            'items.*.unit_price'   => 'required|numeric|min:0',
            'items.*.discount_amount' => 'nullable|numeric|min:0',
            'items.*.tax_rate'     => 'nullable|numeric|min:0|max:100',
            'items.*.options'      => 'nullable|array',
        ];
    }
}
