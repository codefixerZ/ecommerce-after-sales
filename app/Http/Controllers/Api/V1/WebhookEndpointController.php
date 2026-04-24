<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Webhooks\Models\WebhookEndpoint;
use App\Domains\Webhooks\Models\WebhookDelivery;
use App\Domains\Webhooks\Services\WebhookDispatchService;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\WebhookEndpointResource;
use App\Http\Resources\Api\V1\WebhookDeliveryResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * @OA\Tag(name="Webhooks", description="Webhook management endpoints")
 */
class WebhookEndpointController extends Controller
{
    public function index(): JsonResponse
    {
        $endpoints = WebhookEndpoint::withCount('deliveries')
            ->paginate(15);
        return response()->json(['data' => WebhookEndpointResource::collection($endpoints), 'meta' => ['total' => $endpoints->total()]]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'url'             => 'required|url',
            'events'          => 'required|array|min:1',
            'events.*'        => 'string',
            'timeout_seconds' => 'integer|min:5|max:120',
            'max_retries'     => 'integer|min:0|max:10',
            'headers'         => 'nullable|array',
        ]);

        $validated['secret'] = bin2hex(random_bytes(32));

        $endpoint = WebhookEndpoint::create($validated);

        return response()->json([
            'data'   => new WebhookEndpointResource($endpoint),
            'secret' => $validated['secret'],
            'message'=> 'Store this secret safely — it will not be shown again.',
        ], Response::HTTP_CREATED);
    }

    public function show(WebhookEndpoint $webhookEndpoint): JsonResponse
    {
        return response()->json(['data' => new WebhookEndpointResource($webhookEndpoint->load('deliveries'))]);
    }

    public function update(Request $request, WebhookEndpoint $webhookEndpoint): JsonResponse
    {
        $validated = $request->validate([
            'name'            => 'sometimes|string|max:255',
            'url'             => 'sometimes|url',
            'events'          => 'sometimes|array|min:1',
            'is_active'       => 'sometimes|boolean',
            'timeout_seconds' => 'sometimes|integer|min:5|max:120',
            'max_retries'     => 'sometimes|integer|min:0|max:10',
        ]);

        $webhookEndpoint->update($validated);

        return response()->json(['data' => new WebhookEndpointResource($webhookEndpoint)]);
    }

    public function destroy(WebhookEndpoint $webhookEndpoint): JsonResponse
    {
        $webhookEndpoint->delete();
        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function deliveries(WebhookEndpoint $webhookEndpoint, Request $request): JsonResponse
    {
        $deliveries = $webhookEndpoint->deliveries()
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json(['data' => WebhookDeliveryResource::collection($deliveries)]);
    }

    public function retry(WebhookDelivery $delivery, WebhookDispatchService $dispatcher): JsonResponse
    {
        if ($delivery->hasExhaustedRetries()) {
            return response()->json(['message' => 'Delivery has exhausted all retries.'], 422);
        }

        $dispatcher->send($delivery);

        return response()->json([
            'message' => 'Retry dispatched.',
            'data'    => new WebhookDeliveryResource($delivery->fresh()),
        ]);
    }
}
