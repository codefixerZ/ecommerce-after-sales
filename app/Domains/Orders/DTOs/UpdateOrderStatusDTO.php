<?php

namespace App\Domains\Orders\DTOs;

use App\Domains\Orders\Enums\OrderStatus;

readonly class UpdateOrderStatusDTO
{
    public function __construct(
        public OrderStatus $status,
        public ?string $comment = null,
        public ?string $triggeredBy = 'api',
        public ?string $trackingNumber = null,
        public ?string $carrier = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            status:         OrderStatus::from($data['status']),
            comment:        $data['comment'] ?? null,
            triggeredBy:    $data['triggered_by'] ?? 'api',
            trackingNumber: $data['tracking_number'] ?? null,
            carrier:        $data['carrier'] ?? null,
        );
    }
}
