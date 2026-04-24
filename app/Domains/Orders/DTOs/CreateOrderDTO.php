<?php

namespace App\Domains\Orders\DTOs;

readonly class CreateOrderDTO
{
    public function __construct(
        public int $customerId,
        public array $items,
        public ?string $currency = 'EUR',
        public ?float $shippingAmount = 0.0,
        public ?float $discountAmount = 0.0,
        public ?array $shippingAddress = null,
        public ?string $notes = null,
        public ?string $source = 'api',
        public ?array $metadata = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            customerId:      $data['customer_id'],
            items:           $data['items'],
            currency:        $data['currency'] ?? 'EUR',
            shippingAmount:  $data['shipping_amount'] ?? 0.0,
            discountAmount:  $data['discount_amount'] ?? 0.0,
            shippingAddress: $data['shipping_address'] ?? null,
            notes:           $data['notes'] ?? null,
            source:          $data['source'] ?? 'api',
            metadata:        $data['metadata'] ?? null,
        );
    }
}
