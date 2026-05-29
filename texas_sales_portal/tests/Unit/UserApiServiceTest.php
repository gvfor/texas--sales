<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\StaffMonthlyRecord;
use App\Services\UserApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserApiServiceTest extends TestCase
{
    use RefreshDatabase;

    /** @var UserApiService */
    protected $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new UserApiService();
    }

    // -------------------------------------------------------------------------
    // list()
    // -------------------------------------------------------------------------

    public function test_list_returns_only_active_users()
    {
        User::factory()->salesman()->create(['name' => 'Active Sam']);
        User::factory()->create(['is_active' => false, 'name' => 'Inactive Joe']);

        $results = $this->service->list([]);
        $this->assertCount(1, $results);
        $this->assertEquals('Active Sam', $results->first()->name);
    }

    public function test_list_filters_by_user_type()
    {
        User::factory()->salesman()->create();
        User::factory()->admin()->create();

        $salesmen = $this->service->list(['user_type' => 'Salesman']);
        $this->assertCount(1, $salesmen);
    }

    public function test_list_filters_by_search()
    {
        User::factory()->salesman()->create(['name' => 'John Smith']);
        User::factory()->salesman()->create(['name' => 'Jane Doe']);

        $results = $this->service->list(['search' => 'John']);
        $this->assertCount(1, $results);
        $this->assertEquals('John Smith', $results->first()->name);
    }

    // -------------------------------------------------------------------------
    // find()
    // -------------------------------------------------------------------------

    public function test_find_returns_user()
    {
        $user = User::factory()->create();
        $found = $this->service->find($user->id);
        $this->assertNotNull($found);
        $this->assertEquals($user->id, $found->id);
    }

    public function test_find_returns_null_for_missing_user()
    {
        $this->assertNull($this->service->find(9999));
    }

    // -------------------------------------------------------------------------
    // addIncentive()
    // -------------------------------------------------------------------------

    public function test_add_incentive_increments_incentive_field()
    {
        $user = User::factory()->salesman()->create(['incentive' => 0]);
        $this->service->addIncentive($user->id, 150);
        $this->assertEquals(150, $user->fresh()->incentive);
    }

    public function test_add_incentive_throws_for_missing_user()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->service->addIncentive(9999, 100);
    }

    // -------------------------------------------------------------------------
    // setProfitTarget()
    // -------------------------------------------------------------------------

    public function test_set_profit_target_calculates_remaining_target()
    {
        $user = User::factory()->salesman()->create([
            'profit_generated' => 200,
            'monthly_target'   => 0,
        ]);

        $this->service->setProfitTarget($user->id, 1000);
        $fresh = $user->fresh();

        $this->assertEquals(1000, (float) $fresh->monthly_target);
        $this->assertEquals(800,  (float) $fresh->profit_target); // 1000 - 200
    }

    public function test_set_profit_target_allows_negative_target_as_surplus()
    {
        $user = User::factory()->salesman()->create([
            'profit_generated' => 1200,
            'monthly_target'   => 0,
        ]);

        $this->service->setProfitTarget($user->id, 1000);
        $fresh = $user->fresh();

        $this->assertEquals(-200, (float) $fresh->profit_target);
    }

    // -------------------------------------------------------------------------
    // resetStats()
    // -------------------------------------------------------------------------

    public function test_reset_stats_archives_and_resets()
    {
        $user = User::factory()->salesman()->create([
            'profit_generated' => 300,
            'incentive'        => 50,
            'monthly_target'   => 500,
            'profit_target'    => 200,
        ]);

        $this->service->resetStats($user->id);
        $fresh = $user->fresh();

        $this->assertEquals(0, (float) $fresh->profit_generated);
        $this->assertEquals(0, (float) $fresh->incentive);
        $this->assertEquals(500, (float) $fresh->profit_target); // reset to monthly_target

        $this->assertDatabaseHas('staff_monthly_records', [
            'user_id'          => $user->id,
            'profit_generated' => 300,
            'incentive'        => 50,
        ]);
    }

    public function test_reset_stats_throws_for_missing_user()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->service->resetStats(9999);
    }

    // -------------------------------------------------------------------------
    // getHistory()
    // -------------------------------------------------------------------------

    public function test_get_history_returns_monthly_records()
    {
        $user = User::factory()->salesman()->create();
        StaffMonthlyRecord::create([
            'user_id'          => $user->id,
            'month'            => 'March',
            'year'             => 2025,
            'profit_generated' => 800,
            'incentive'        => 0,
            'profit_target'    => 1000,
            'target_achieved'  => false,
        ]);

        $history = $this->service->getHistory($user->id);
        $this->assertCount(1, $history);
    }
}
