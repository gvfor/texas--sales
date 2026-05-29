<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_add_profit_increments_profit_generated_and_decrements_profit_target()
    {
        $user = User::factory()->salesman()->create([
            'profit_generated' => 0,
            'profit_target'    => 500,
        ]);

        $user->addProfit(100);
        $user->refresh();

        $this->assertEquals(100, (float) $user->profit_generated);
        $this->assertEquals(400, (float) $user->profit_target);
    }

    public function test_add_profit_zero_is_a_noop()
    {
        $user = User::factory()->salesman()->create([
            'profit_generated' => 50,
            'profit_target'    => 450,
        ]);

        $user->addProfit(0);
        $user->refresh();

        $this->assertEquals(50,  (float) $user->profit_generated);
        $this->assertEquals(450, (float) $user->profit_target);
    }

    public function test_add_profit_negative_is_a_noop()
    {
        $user = User::factory()->salesman()->create([
            'profit_generated' => 50,
            'profit_target'    => 450,
        ]);

        $user->addProfit(-20);
        $user->refresh();

        $this->assertEquals(50,  (float) $user->profit_generated);
        $this->assertEquals(450, (float) $user->profit_target);
    }

    public function test_remove_profit_reverses_add_profit()
    {
        $user = User::factory()->salesman()->create([
            'profit_generated' => 100,
            'profit_target'    => 400,
        ]);

        $user->removeProfit(100);
        $user->refresh();

        $this->assertEquals(0,   (float) $user->profit_generated);
        $this->assertEquals(500, (float) $user->profit_target);
    }

    public function test_remove_profit_zero_is_a_noop()
    {
        $user = User::factory()->salesman()->create([
            'profit_generated' => 100,
            'profit_target'    => 400,
        ]);

        $user->removeProfit(0);
        $user->refresh();

        $this->assertEquals(100, (float) $user->profit_generated);
        $this->assertEquals(400, (float) $user->profit_target);
    }

    public function test_user_type_is_not_mass_assignable()
    {
        $this->assertNotContains('user_type', (new User())->getFillable());
    }

    public function test_is_active_is_not_mass_assignable()
    {
        $this->assertNotContains('is_active', (new User())->getFillable());
    }
}
