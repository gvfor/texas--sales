<?php

namespace Database\Factories;

use App\Models\FlightBooking;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class FlightBookingFactory extends Factory
{
    protected $model = FlightBooking::class;

    public function definition()
    {
        return [
            'user_id'           => User::factory(),
            'from_location'     => $this->faker->city(),
            'to_location'       => $this->faker->city(),
            'payment_method'    => 'cash',
            'processing_status' => 'pending',
            'payment_status'    => 'pending',
        ];
    }

    public function pending()
    {
        return $this->state(function (array $attributes) {
            return ['processing_status' => 'pending'];
        });
    }

    public function success()
    {
        return $this->state(function (array $attributes) {
            return [
                'processing_status' => 'success',
                'payment_status'    => 'success',
            ];
        });
    }
}
