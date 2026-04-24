<?php

namespace Database\Factories;

use App\Domains\Webhooks\Models\WebhookEndpoint;
use Illuminate\Database\Eloquent\Factories\Factory;

class WebhookEndpointFactory extends Factory
{
    protected $model = WebhookEndpoint::class;

    public function definition(): array
    {
        return [
            'name'            => $this->faker->company() . ' Webhook',
            'url'             => $this->faker->url(),
            'secret'          => bin2hex(random_bytes(32)),
            'events'          => ['order.status_updated', 'order.created'],
            'is_active'       => true,
            'timeout_seconds' => 30,
            'max_retries'     => 3,
            'api_version'     => 'v1',
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
