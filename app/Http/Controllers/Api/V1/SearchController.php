<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Search\OrderSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(name="Search", description="Elasticsearch search endpoints")
 */
class SearchController extends Controller
{
    public function __construct(private readonly OrderSearchService $searchService) {}

    /**
     * @OA\Get(
     *   path="/api/v1/search",
     *   tags={"Search"},
     *   summary="Full-text search across orders",
     *   @OA\Parameter(name="q", in="query", required=true, @OA\Schema(type="string")),
     *   @OA\Parameter(name="status", in="query", @OA\Schema(type="string")),
     *   @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *   @OA\Response(response=200, description="Search results"),
     *   security={{"sanctum": {}}}
     * )
     */
    public function orders(Request $request): JsonResponse
    {
        $request->validate(['q' => 'required|string|min:2|max:255']);

        $results = $this->searchService->search(
            query:   $request->q,
            filters: $request->only(['status', 'payment_status']),
            page:    $request->integer('page', 1),
            perPage: $request->integer('per_page', 15),
        );

        return response()->json($results);
    }
}
