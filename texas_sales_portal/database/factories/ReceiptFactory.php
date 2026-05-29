<?php

namespace Database\Factories;

use App\Models\Receipt;
use App\Models\Head;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReceiptFactory extends Factory
{
    protected $model = Receipt::class;

    public function definition()
    {
        return [
            'created_by'   => User::factory(),
            'head_id'      => Head::factory(),
            'narration'    => $this->faker->sentence(),
            'service'      => $this->faker->randomElement(['flights', 'hotels', 'others']),
            'amount'       => $this->faker->randomFloat(3, 10, 500),
            'payment_mode' => 'cash',
            'status'       => 'pending',
        ];
    }

    public function online()
    {
        return $this->state(function (array $attributes) {
            return [
                'payment_mode' => 'online',
                'bank_id'      => 1,
                'bank_name'    => 'Test Bank',
            ];
        });
    }

    public function success()
    {
        return $this->state(function (array $attributes) {
            return ['status' => 'success'];
        });
    }
}
