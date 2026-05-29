<?php

namespace Tests\Unit;

use App\Models\Receipt;
use App\Models\Head;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_id_is_auto_generated_on_create()
    {
        $receipt = Receipt::factory()->create();
        $this->assertMatchesRegularExpression('/^INV\d{4}$/', $receipt->receipt_id);
    }

    public function test_formatted_amount_formats_to_three_decimal_places()
    {
        $receipt = Receipt::factory()->create(['amount' => 75.5]);
        $this->assertEquals('75.500 BHD', $receipt->formatted_amount);
    }

    public function test_status_badge_class_maps_pending()
    {
        $receipt = Receipt::factory()->create(['status' => 'pending']);
        $this->assertEquals('text-light-warning', $receipt->status_badge_class);
    }

    public function test_status_badge_class_maps_collection()
    {
        $receipt = Receipt::factory()->create(['status' => 'collection']);
        $this->assertEquals('text-light-warning', $receipt->status_badge_class);
    }

    public function test_status_badge_class_maps_collected()
    {
        $receipt = Receipt::factory()->create(['status' => 'collected']);
        $this->assertEquals('text-light-info', $receipt->status_badge_class);
    }

    public function test_status_badge_class_maps_success()
    {
        $receipt = Receipt::factory()->create(['status' => 'success']);
        $this->assertEquals('text-light-success', $receipt->status_badge_class);
    }

    public function test_status_label_is_uppercased()
    {
        $receipt = Receipt::factory()->create(['status' => 'pending']);
        $this->assertEquals('PENDING', $receipt->status_label);
    }

    public function test_scope_by_status_filters_correctly()
    {
        Receipt::factory()->create(['status' => 'pending']);
        Receipt::factory()->create(['status' => 'success']);

        $pending = Receipt::byStatus('pending')->get();
        $this->assertCount(1, $pending);
        $this->assertEquals('pending', $pending->first()->status);
    }

    public function test_scope_by_payment_mode_filters_correctly()
    {
        Receipt::factory()->create(['payment_mode' => 'cash']);
        Receipt::factory()->online()->create();

        $online = Receipt::byPaymentMode('online')->get();
        $this->assertCount(1, $online);
        $this->assertEquals('online', $online->first()->payment_mode);
    }

    public function test_scope_for_user_scopes_to_created_by()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $head  = Head::factory()->create(['created_by' => $userA->id]);

        Receipt::factory()->create(['created_by' => $userA->id, 'head_id' => $head->id]);
        Receipt::factory()->create(['created_by' => $userA->id, 'head_id' => $head->id]);
        Receipt::factory()->create(['created_by' => $userB->id]);

        $this->assertCount(2, Receipt::forUser($userA->id)->get());
    }
}
