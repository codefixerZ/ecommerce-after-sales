<?php

namespace App\Domains\Orders\Enums;

enum FulfillmentStatus: string
{
    case UNFULFILLED = 'unfulfilled';
    case PARTIAL     = 'partial';
    case FULFILLED   = 'fulfilled';
    case RETURNED    = 'returned';

    public function label(): string
    {
        return match($this) {
            self::UNFULFILLED => 'Unfulfilled',
            self::PARTIAL     => 'Partial',
            self::FULFILLED   => 'Fulfilled',
            self::RETURNED    => 'Returned',
        };
    }
}
