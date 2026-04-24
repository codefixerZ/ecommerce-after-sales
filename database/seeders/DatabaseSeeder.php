<?php

namespace Database\Seeders;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\PaymentStatus;
use App\Domains\Orders\Models\Customer;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Webhooks\Models\WebhookEndpoint;
use App\Domains\Integrations\Models\IntegrationLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin user for Filament
        \App\Models\User::firstOrCreate(
            ['email' => 'admin@ecommerce.com'],
            [
                'name'     => 'Admin',
                'password' => Hash::make('password'),
            ]
        );

        // Customers
        $customers = Customer::factory()->count(20)->create();

        // Orders across lifecycle stages
        $customers->each(function (Customer $customer) {
            // Mix of statuses
            Order::factory()->for($customer)->hasItems(rand(1, 3))->count(2)->create();
            Order::factory()->for($customer)->paid()->hasItems(1)->create();
            Order::factory()->for($customer)->shipped()->hasItems(2)->create();
        });

        // Webhook endpoints
        WebhookEndpoint::factory()->create([
            'name'   => 'Postman Test Endpoint',
            'url'    => 'https://webhook.site/test',
            'events' => ['order.status_updated', 'order.created', '*'],
        ]);

        WebhookEndpoint::factory()->count(3)->create();

        // Integration logs samples
        $orders = Order::inRandomOrder()->limit(5)->get();
        foreach ($orders as $order) {
            IntegrationLog::create([
                'integration'     => 'erp',
                'action'          => 'sync_order',
                'direction'       => 'outbound',
                'status'          => 'success',
                'external_reference' => $order->order_number,
                'response_status' => 200,
                'duration_ms'     => rand(50, 500),
                'subject_type'    => Order::class,
                'subject_id'      => $order->id,
            ]);
        }

        $this->command->info('Seeded successfully!');
        $this->command->info('Admin: admin@ecommerce.com / password');
    }
}
