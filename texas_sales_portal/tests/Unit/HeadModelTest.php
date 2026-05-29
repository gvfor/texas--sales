<?php

namespace Tests\Unit;

use App\Models\Head;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeadModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_id_is_auto_generated_on_create()
    {
        $head = Head::factory()->create();
        $this->assertMatchesRegularExpression('/^TX\d{3}$/', $head->user_id);
    }

    public function test_name_accessor_concatenates_first_and_last_name()
    {
        $head = Head::factory()->create([
            'first_name' => 'Ali',
            'last_name'  => 'Khan',
        ]);

        $this->assertEquals('Ali Khan', $head->name);
    }

    public function test_name_accessor_handles_empty_last_name()
    {
        $head = Head::factory()->create([
            'first_name' => 'Ali',
            'last_name'  => '',
        ]);

        $this->assertEquals('Ali', trim($head->name));
    }

    public function test_formatted_balance_formats_to_three_decimal_places()
    {
        $head = Head::factory()->create(['balance' => 125.5]);
        $this->assertEquals('125.500 BHD', $head->formatted_balance);
    }

    public function test_formatted_wallet_formats_zero_correctly()
    {
        $head = Head::factory()->create(['wallet' => 0]);
        $this->assertEquals('0.000 BHD', $head->formatted_wallet);
    }

    public function test_scope_active_returns_only_active_heads()
    {
        Head::factory()->create(['status' => 'active']);
        Head::factory()->inactive()->create();

        $active = Head::active()->get();
        $this->assertCount(1, $active);
        $this->assertEquals('active', $active->first()->status);
    }

    public function test_scope_for_user_filters_by_created_by()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        Head::factory()->create(['created_by' => $userA->id]);
        Head::factory()->create(['created_by' => $userA->id]);
        Head::factory()->create(['created_by' => $userB->id]);

        $headsForA = Head::forUser($userA->id)->get();
        $this->assertCount(2, $headsForA);
    }
}
