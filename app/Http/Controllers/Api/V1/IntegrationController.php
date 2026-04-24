<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Integrations\ERP\ErpService;
use App\Domains\Integrations\Models\IntegrationLog;
use App\Domains\Integrations\Shopify\ShopifyService;
use App\Domains\Integrations\Stripe\StripeService;
use App\Domains\Orders\Models\Order;
use App\Http\Controllers\Controller;
use App\Jobs\SyncOrderToErpJob;
use App\Jobs\SyncShopifyOrderJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="Integrations", description="Third-party integration endpoints")
 */
class IntegrationController extends Controller
{
    public function erpSyncOrder(Order $order): JsonResponse
    {
        SyncOrderToErpJob::dispatch($order);
        return response()->json(['message' => 'ERP sync queued.', 'order_id' => $order->id]);
    }

    public function erpProducts(ErpService $erp, Request $request): JsonResponse
    {
        $products = $erp->fetchProducts($request->integer('page', 1));
        return response()->json(['data' => $products]);
    }

    public function shopifyImport(Request $request): JsonResponse
    {
        $request->validate(['shopify_order_id' => 'required|string']);
        SyncShopifyOrderJob::dispatch($request->shopify_order_id);
        return response()->json(['message' => 'Shopify import queued.']);
    }

    public function stripeCreateIntent(Order $order, StripeService $stripe): JsonResponse
    {
        $result = $stripe->createPaymentIntent($order);
        return response()->json($result);
    }

    public function stripeWebhook(Request $request, StripeService $stripe): JsonResponse
    {
        $result = $stripe->handleWebhook(
            $request->getContent(),
            $request->header('Stripe-Signature', '')
        );

        if (isset($result['valid']) && ! $result['valid']) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        return response()->json(['received' => true]);
    }

    public function logs(Request $request): JsonResponse
    {
        $logs = IntegrationLog::query()
            ->when($request->integration, fn ($q, $v) => $q->where('integration', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json(['data' => $logs]);
    }
}
