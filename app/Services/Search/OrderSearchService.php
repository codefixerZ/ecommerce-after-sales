<?php

namespace App\Services\Search;

use App\Domains\Orders\Models\Order;
use Elastic\Elasticsearch\ClientBuilder;
use Elastic\Elasticsearch\Client;
use Illuminate\Support\Facades\Log;

class OrderSearchService
{
    private Client $client;
    private string $index;

    public function __construct()
    {
        $this->client = ClientBuilder::create()
            ->setHosts([config('integrations.elasticsearch.host')])
            ->build();

        $this->index = config('integrations.elasticsearch.index_orders');
    }

    public function search(string $query, array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $from = ($page - 1) * $perPage;

        $body = [
            'from' => $from,
            'size' => $perPage,
            'query' => [
                'bool' => [
                    'must' => [
                        [
                            'multi_match' => [
                                'query'     => $query,
                                'fields'    => [
                                    'order_number^3',
                                    'customer_name^2',
                                    'customer_email^2',
                                    'tracking_number',
                                    'external_id',
                                ],
                                'fuzziness' => 'AUTO',
                                'type'      => 'best_fields',
                            ],
                        ],
                    ],
                    'filter' => $this->buildFilters($filters),
                ],
            ],
            'sort' => [
                ['_score' => ['order' => 'desc']],
                ['created_at' => ['order' => 'desc']],
            ],
            'highlight' => [
                'fields' => [
                    'order_number'   => new \stdClass(),
                    'customer_name'  => new \stdClass(),
                    'customer_email' => new \stdClass(),
                ],
            ],
        ];

        try {
            $response = $this->client->search([
                'index' => $this->index,
                'body'  => $body,
            ]);

            $hits  = $response['hits']['hits'] ?? [];
            $total = $response['hits']['total']['value'] ?? 0;

            return [
                'data'  => array_map(fn ($hit) => array_merge($hit['_source'], [
                    '_score'      => $hit['_score'],
                    '_highlights' => $hit['highlight'] ?? [],
                ]), $hits),
                'meta'  => [
                    'total'        => $total,
                    'page'         => $page,
                    'per_page'     => $perPage,
                    'last_page'    => (int) ceil($total / $perPage),
                    'query'        => $query,
                ],
            ];
        } catch (\Throwable $e) {
            Log::warning('Elasticsearch search failed, falling back to MySQL', [
                'query' => $query,
                'error' => $e->getMessage(),
            ]);

            return $this->fallbackSearch($query, $filters, $page, $perPage);
        }
    }

    public function indexOrder(Order $order): void
    {
        $order->loadMissing('customer', 'items');

        $doc = [
            'id'                 => $order->id,
            'order_number'       => $order->order_number,
            'external_id'        => $order->external_id,
            'status'             => $order->status->value,
            'payment_status'     => $order->payment_status->value,
            'fulfillment_status' => $order->fulfillment_status->value,
            'customer_name'      => $order->customer?->name,
            'customer_email'     => $order->customer?->email,
            'total_amount'       => $order->total_amount,
            'currency'           => $order->currency,
            'tracking_number'    => $order->tracking_number,
            'source'             => $order->source,
            'items'              => $order->items->map(fn ($item) => [
                'sku'  => $item->sku,
                'name' => $item->name,
            ])->toArray(),
            'created_at'         => $order->created_at?->toIso8601String(),
            'updated_at'         => $order->updated_at?->toIso8601String(),
        ];

        try {
            $this->client->index([
                'index' => $this->index,
                'id'    => (string) $order->id,
                'body'  => $doc,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to index order in Elasticsearch', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);
        }
    }

    public function deleteOrder(int $orderId): void
    {
        try {
            $this->client->delete([
                'index' => $this->index,
                'id'    => (string) $orderId,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to delete order from Elasticsearch', [
                'order_id' => $orderId,
                'error'    => $e->getMessage(),
            ]);
        }
    }

    public function createIndex(): void
    {
        $params = [
            'index' => $this->index,
            'body'  => [
                'settings' => [
                    'number_of_shards'   => 1,
                    'number_of_replicas' => 0,
                    'analysis'           => [
                        'analyzer' => [
                            'order_analyzer' => [
                                'type'      => 'custom',
                                'tokenizer' => 'standard',
                                'filter'    => ['lowercase', 'asciifolding', 'edge_ngram_filter'],
                            ],
                        ],
                        'filter' => [
                            'edge_ngram_filter' => [
                                'type'     => 'edge_ngram',
                                'min_gram' => 2,
                                'max_gram' => 20,
                            ],
                        ],
                    ],
                ],
                'mappings' => [
                    'properties' => [
                        'id'              => ['type' => 'integer'],
                        'order_number'    => ['type' => 'text', 'analyzer' => 'order_analyzer', 'search_analyzer' => 'standard'],
                        'external_id'     => ['type' => 'keyword'],
                        'status'          => ['type' => 'keyword'],
                        'payment_status'  => ['type' => 'keyword'],
                        'customer_name'   => ['type' => 'text', 'analyzer' => 'order_analyzer', 'search_analyzer' => 'standard'],
                        'customer_email'  => ['type' => 'text', 'analyzer' => 'order_analyzer', 'search_analyzer' => 'standard', 'fields' => ['keyword' => ['type' => 'keyword']]],
                        'tracking_number' => ['type' => 'keyword'],
                        'total_amount'    => ['type' => 'double'],
                        'currency'        => ['type' => 'keyword'],
                        'source'          => ['type' => 'keyword'],
                        'created_at'      => ['type' => 'date'],
                        'updated_at'      => ['type' => 'date'],
                    ],
                ],
            ],
        ];

        try {
            $this->client->indices()->create($params);
        } catch (\Throwable $e) {
            Log::info('Elasticsearch index already exists or creation skipped', ['error' => $e->getMessage()]);
        }
    }

    private function buildFilters(array $filters): array
    {
        $clauses = [];

        foreach (['status', 'payment_status', 'currency'] as $field) {
            if (! empty($filters[$field])) {
                $clauses[] = ['term' => [$field => $filters[$field]]];
            }
        }

        return $clauses;
    }

    private function fallbackSearch(string $query, array $filters, int $page, int $perPage): array
    {
        $q = Order::with('customer')
            ->search($query)
            ->orWhereHas('customer', fn ($q) => $q->search($query));

        foreach ($filters as $key => $value) {
            if (in_array($key, ['status', 'payment_status'])) {
                $q->where($key, $value);
            }
        }

        $paginated = $q->paginate($perPage, ['*'], 'page', $page);

        return [
            'data' => $paginated->items(),
            'meta' => [
                'total'     => $paginated->total(),
                'page'      => $page,
                'per_page'  => $perPage,
                'last_page' => $paginated->lastPage(),
                'query'     => $query,
                'source'    => 'mysql_fallback',
            ],
        ];
    }
}
