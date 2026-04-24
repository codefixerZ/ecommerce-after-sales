<?php

namespace App\Domains\Orders\Services;

use App\Domains\Orders\DTOs\CreateOrderDTO;
use App\Domains\Orders\DTOs\UpdateOrderStatusDTO;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Orders\Models\OrderStatusHistory;
use App\Domains\Orders\Enums\FulfillmentStatus;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\PaymentStatus;
use App\Events\OrderCreated;
use App\Events\OrderStatusUpdated;
use App\Exceptions\InvalidStatusTransitionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class OrderService
{
    public function createOrder(CreateOrderDTO $dto): Order
    {
        return DB::transaction(function () use ($dto) {
            $order = Order::create([
                'customer_id'     => $dto->customerId,
                'currency'        => $dto->currency,
                'shipping_amount' => $dto->shippingAmount,
                'discount_amount' => $dto->discountAmount,
                'shipping_address'=> $dto->shippingAddress,
                'notes'           => $dto->notes,
                'source'          => $dto->source,
                'metadata'        => $dto->metadata,
                'status'             => OrderStatus::CREATED,
                'payment_status'     => PaymentStatus::PENDING,
                'fulfillment_status' => FulfillmentStatus::UNFULFILLED,
            ]);

            foreach ($dto->items as $itemData) {
                $item = new OrderItem([
                    'sku'             => $itemData['sku'],
                    'product_id'      => $itemData['product_id'] ?? null,
                    'name'            => $itemData['name'],
                    'description'     => $itemData['description'] ?? null,
                    'quantity'        => $itemData['quantity'],
                    'unit_price'      => $itemData['unit_price'],
                    'discount_amount' => $itemData['discount_amount'] ?? 0,
                    'tax_rate'        => $itemData['tax_rate'] ?? 0,
                    'options'         => $itemData['options'] ?? null,
                ]);

                $item->calculateSubtotal();
                $order->items()->save($item);
            }

            $order->load('items');
            $order->recalculateTotals();
            $order->save();

            OrderStatusHistory::create([
                'order_id'    => $order->id,
                'from_status' => null,
                'to_status'   => OrderStatus::CREATED->value,
                'triggerd_by' => $dto->source,
            ]);

            event(new OrderCreated($order));

            Log::info('Order created', [
                'order_id'     => $order->id,
                'order_number' => $order->order_number,
                'customer_id'  => $order->customer_id,
            ]);

            return $order->load('customer', 'items', 'statusHistories');
        });
    }

    public function updateStatus(Order $order, UpdateOrderStatusDTO $dto): Order
    {
        $previousStatus = $order->status;

        if (! $order->canTransitionTo($dto->status)) {
            throw new InvalidStatusTransitionException(
                "Cannot transition from {$previousStatus->value} to {$dto->status->value}"
            );
        }

        return DB::transaction(function () use ($order, $dto, $previousStatus) {
            $updates = ['status' => $dto->status];

            if ($dto->trackingNumber) {
                $updates['tracking_number'] = $dto->trackingNumber;
            }
            if ($dto->carrier) {
                $updates['carrier'] = $dto->carrier;
            }

            match ($dto->status) {
                OrderStatus::PAID      => $updates['paid_at'] = now(),
                OrderStatus::SHIPPED   => $updates['shipped_at'] = now(),
                OrderStatus::DELIVERED => $updates['delivered_at'] = now(),
                default                => null,
            };

            $order->update($updates);

            OrderStatusHistory::create([
                'order_id'    => $order->id,
                'from_status' => $previousStatus->value,
                'to_status'   => $dto->status->value,
                'triggerd_by' => $dto->triggeredBy,
                'comment'     => $dto->comment,
            ]);

            Cache::forget("order:{$order->id}");

            event(new OrderStatusUpdated($order, $previousStatus, $dto->status, $dto->triggeredBy));

            Log::info('Order status updated', [
                'order_id'        => $order->id,
                'previous_status' => $previousStatus->value,
                'new_status'      => $dto->status->value,
            ]);

            return $order->fresh('customer', 'items', 'statusHistories');
        });
    }

    public function findOrder(int $id): Order
    {
        return Cache::remember("order:{$id}", 300, fn () =>
            Order::with('customer', 'items', 'statusHistories')->findOrFail($id)
        );
    }
}
