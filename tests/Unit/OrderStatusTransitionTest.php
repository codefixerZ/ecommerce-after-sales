<?php

use App\Domains\Orders\Enums\OrderStatus;

it('allows valid status transitions from CREATED', function () {
    expect(OrderStatus::CREATED->canTransitionTo(OrderStatus::PAID))->toBeTrue();
    expect(OrderStatus::CREATED->canTransitionTo(OrderStatus::CANCELLED))->toBeTrue();
});

it('rejects invalid transitions from CREATED', function () {
    expect(OrderStatus::CREATED->canTransitionTo(OrderStatus::SHIPPED))->toBeFalse();
    expect(OrderStatus::CREATED->canTransitionTo(OrderStatus::DELIVERED))->toBeFalse();
    expect(OrderStatus::CREATED->canTransitionTo(OrderStatus::RETURNED))->toBeFalse();
});

it('allows full happy path transitions', function () {
    expect(OrderStatus::CREATED->canTransitionTo(OrderStatus::PAID))->toBeTrue();
    expect(OrderStatus::PAID->canTransitionTo(OrderStatus::PROCESSING))->toBeTrue();
    expect(OrderStatus::PROCESSING->canTransitionTo(OrderStatus::SHIPPED))->toBeTrue();
    expect(OrderStatus::SHIPPED->canTransitionTo(OrderStatus::DELIVERED))->toBeTrue();
});

it('delivered orders can only be returned', function () {
    expect(OrderStatus::DELIVERED->canTransitionTo(OrderStatus::RETURNED))->toBeTrue();
    expect(OrderStatus::DELIVERED->canTransitionTo(OrderStatus::CANCELLED))->toBeFalse();
});

it('terminal states have no transitions', function () {
    expect(OrderStatus::RETURNED->allowedTransitions())->toBeEmpty();
    expect(OrderStatus::CANCELLED->allowedTransitions())->toBeEmpty();
});

it('has correct labels', function () {
    expect(OrderStatus::CREATED->label())->toBe('Created');
    expect(OrderStatus::SHIPPED->label())->toBe('Shipped');
    expect(OrderStatus::DELIVERED->label())->toBe('Delivered');
});
