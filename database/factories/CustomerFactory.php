<?php

namespace Database\Factories;

use App\Domains\Orders\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'name'     => $this->faker->name(),
            'email'    => $this->faker->unique()->safeEmail(),
            'phone'    => $this->faker->phoneNumber(),
            'currency' => $this->faker->randomElement(['EUR', 'USD', 'GBP']),
            'source'   => $this->faker->randomElement(['api', 'shopify', 'manual']),
            'shipping_address' => [
                'street' => $this->faker->streetAddress(),
                'city'   => $this->faker->city(),
                'zip'    => $this->faker->postcode(),
                'country'=> $this->faker->countryCode(),
            ],
        ];
    }
}
