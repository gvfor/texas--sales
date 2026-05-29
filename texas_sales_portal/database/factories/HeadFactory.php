<?php

namespace Database\Factories;

use App\Models\Head;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class HeadFactory extends Factory
{
    protected $model = Head::class;

    public function definition()
    {
        return [
            'created_by' => User::factory(),
            'first_name' => $this->faker->firstName(),
            'last_name'  => $this->faker->lastName(),
            'mobile_no'  => $this->faker->numerify('3#######'),
            'email'      => $this->faker->unique()->safeEmail(),
            'nationality'=> $this->faker->country(),
            'address'    => $this->faker->address(),
            'balance'    => 0,
            'wallet'     => 0,
            'status'     => 'active',
            'type'       => 'individual',
        ];
    }

    public function inactive()
    {
        return $this->state(function (array $attributes) {
            return ['status' => 'inactive'];
        });
    }
}
