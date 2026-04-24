<?php

namespace App\Domains\Webhooks\Enums;

enum DeliveryStatus: string
{
    case PENDING  = 'pending';
    case SUCCESS  = 'success';
    case FAILED   = 'failed';
    case RETRYING = 'retrying';

    public function label(): string
    {
        return match($this) {
            self::PENDING  => 'Pending',
            self::SUCCESS  => 'Success',
            self::FAILED   => 'Failed',
            self::RETRYING => 'Retrying',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::PENDING  => 'yellow',
            self::SUCCESS  => 'green',
            self::FAILED   => 'red',
            self::RETRYING => 'orange',
        };
    }
}
