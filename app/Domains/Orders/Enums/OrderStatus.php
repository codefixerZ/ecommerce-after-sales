<?php

namespace App\Domains\Orders\Enums;

enum OrderStatus: string
{
    case CREATED = 'created';
    case PAID = 'paid';
    case PROCESSING = 'processing';
    case SHIPPED = 'shipped';
    case DELIVERED = 'delivered';
    case RETURNED = 'returned';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match($this) {
            self::CREATED    => 'Created',
            self::PAID       => 'Paid',
            self::PROCESSING => 'Processing',
            self::SHIPPED    => 'Shipped',
            self::DELIVERED  => 'Delivered',
            self::RETURNED   => 'Returned',
            self::CANCELLED  => 'Cancelled',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::CREATED    => 'gray',
            self::PAID       => 'blue',
            self::PROCESSING => 'yellow',
            self::SHIPPED    => 'indigo',
            self::DELIVERED  => 'green',
            self::RETURNED   => 'orange',
            self::CANCELLED  => 'red',
        };
    }

    public function allowedTransitions(): array
    {
        return match($this) {
            self::CREATED    => [self::PAID, self::CANCELLED],
            self::PAID       => [self::PROCESSING, self::CANCELLED],
            self::PROCESSING => [self::SHIPPED, self::CANCELLED],
            self::SHIPPED    => [self::DELIVERED, self::RETURNED],
            self::DELIVERED  => [self::RETURNED],
            self::RETURNED   => [],
            self::CANCELLED  => [],
        };
    }

    public function canTransitionTo(self $newStatus): bool
    {
        return in_array($newStatus, $this->allowedTransitions());
    }
}
