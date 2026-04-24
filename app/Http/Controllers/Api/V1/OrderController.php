<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\Orders\DTOs\CreateOrderDTO;
use App\Domains\Orders\DTOs\UpdateOrderStatusDTO;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\OrderService;
use App\Exceptions\InvalidStatusTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateOrderRequest;
use App\Http\Requests\Api\V1\UpdateOrderStatusRequest;
use App\Http\Resources\Api\V1\OrderResource;
use App\Http\Resources\Api\V1\OrderCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;

/**
 * @OA\Tag(name="Orders", description="Order management endpoints")
 */
class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    /**
     * @OA\Get(
     *   path="/api/v1/orders",
     *   tags={"Orders"},
     *   summary="List orders with filters",
     *   @OA\Parameter(name="filter[status]", in="query", @OA\Schema(type="string")),
     *   @OA\Parameter(name="filter[customer_id]", in="query", @OA\Schema(type="integer")),
     *   @OA\Parameter(name="sort", in="query", @OA\Schema(type="string", example="-created_at")),
     *   @OA\Parameter(name="page", in="query", @OA\Schema(type="integer")),
     *   @OA\Response(response=200, description="Paginated order list"),
     *   security={{"sanctum": {}}}
     * )
     */
    public function index(Request $request): OrderCollection
    {
        $orders = QueryBuilder::for(Order::class)
            ->allowedFilters(
                AllowedFilter::exact('status'),
                AllowedFilter::exact('payment_status'),
                AllowedFilter::exact('customer_id'),
                AllowedFilter::exact('source'),
                AllowedFilter::scope('search', 'search'),
            )
            ->allowedSorts('created_at', 'total_amount', 'status', 'order_number')
            ->defaultSort('-created_at')
            ->with(['customer', 'items'])
            ->paginate($request->get('per_page', 15));

        return new OrderCollection($orders);
    }

    /**
     * @OA\Post(
     *   path="/api/v1/orders",
     *   tags={"Orders"},
     *   summary="Create a new order",
     *   @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/CreateOrderRequest")),
     *   @OA\Response(response=201, description="Order created"),
     *   security={{"sanctum": {}}}
     * )
     */
    public function store(CreateOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->createOrder(
            CreateOrderDTO::fromArray($request->validated())
        );

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * @OA\Get(
     *   path="/api/v1/orders/{id}",
     *   tags={"Orders"},
     *   summary="Get order by ID",
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *   @OA\Response(response=200, description="Order details"),
     *   security={{"sanctum": {}}}
     * )
     */
    public function show(int $id): OrderResource
    {
        return new OrderResource($this->orderService->findOrder($id));
    }

    /**
     * @OA\Put(
     *   path="/api/v1/orders/{id}/status",
     *   tags={"Orders"},
     *   summary="Update order status",
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *   @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/UpdateOrderStatusRequest")),
     *   @OA\Response(response=200, description="Status updated"),
     *   security={{"sanctum": {}}}
     * )
     */
    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        try {
            $updatedOrder = $this->orderService->updateStatus(
                $order,
                UpdateOrderStatusDTO::fromArray($request->validated())
            );

            return (new OrderResource($updatedOrder))->response();
        } catch (InvalidStatusTransitionException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'error'   => 'invalid_status_transition',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
