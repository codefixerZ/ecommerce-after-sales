<?php

use App\Domains\Webhooks\Services\WebhookDispatchService;

it('verifies valid HMAC-SHA256 signature', function () {
    $secret  = bin2hex(random_bytes(16));
    $payload = json_encode(['event' => 'order.status_updated', 'order_id' => 123]);
    $sig     = 'sha256=' . hash_hmac('sha256', $payload, $secret);

    expect(WebhookDispatchService::verifySignature($payload, $sig, $secret))->toBeTrue();
});

it('rejects tampered payloads', function () {
    $secret  = 'my-secret';
    $payload = json_encode(['event' => 'order.status_updated']);
    $sig     = 'sha256=' . hash_hmac('sha256', $payload, $secret);

    $tampered = json_encode(['event' => 'order.deleted']); // different payload

    expect(WebhookDispatchService::verifySignature($tampered, $sig, $secret))->toBeFalse();
});

it('rejects wrong secret', function () {
    $payload  = json_encode(['order_id' => 1]);
    $validSig = 'sha256=' . hash_hmac('sha256', $payload, 'correct-secret');

    expect(WebhookDispatchService::verifySignature($payload, $validSig, 'wrong-secret'))->toBeFalse();
});

it('rejects malformed signature', function () {
    $payload = json_encode(['order_id' => 1]);

    expect(WebhookDispatchService::verifySignature($payload, 'not-a-valid-sig', 'secret'))->toBeFalse();
});
