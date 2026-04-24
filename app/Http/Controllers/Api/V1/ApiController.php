<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'E-Commerce After-Sales API',
    description: 'Scalable backend for managing after-sales operations: order tracking, customer notifications, third-party integrations (ERP, Shopify, Stripe), and webhook dispatch.',
    contact: new OA\Contact(email: 'api@ecommerce.com')
)]
#[OA\Server(url: '/api', description: 'API Server')]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT'
)]
#[OA\Tag(name: 'Orders', description: 'Order lifecycle management')]
#[OA\Tag(name: 'Webhooks', description: 'Webhook endpoint management')]
#[OA\Tag(name: 'Search', description: 'Elasticsearch full-text search')]
#[OA\Tag(name: 'Integrations', description: 'ERP, Shopify, Stripe integrations')]
class ApiController extends Controller {}
