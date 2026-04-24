<?php

namespace App\Http\Requests\Api\V1;

use App\Domains\Orders\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @OA\Schema(
 *   schema="UpdateOrderStatusRequest",
 *   required={"status"},
 *   @OA\Property(property="status", type="string", enum={"paid","processing","shipped","delivered","returned","cancelled"}),
 *   @OA\Property(property="comment", type="string"),
 *   @OA\Property(property="tracking_number", type="string"),
 *   @OA\Property(property="carrier", type="string")
 * )
 */
class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status'          => ['required', Rule::enum(OrderStatus::class)],
            'comment'         => 'nullable|string|max:500',
            'triggered_by'    => 'nullable|string|max:100',
            'tracking_number' => 'nullable|string|max:100',
            'carrier'         => 'nullable|string|max:100',
        ];
    }
}
