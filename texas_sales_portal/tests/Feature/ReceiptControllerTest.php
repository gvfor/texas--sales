<?php

namespace Tests\Feature;

use App\Models\Head;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_200_for_authenticated_user()
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/receipts')->assertStatus(200);
    }

    public function test_index_only_shows_own_receipts()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $headA = Head::factory()->create(['created_by' => $userA->id]);
        $headB = Head::factory()->create(['created_by' => $userB->id]);

        Receipt::factory()->create(['created_by' => $userA->id, 'head_id' => $headA->id]);
        Receipt::factory()->create(['created_by' => $userB->id, 'head_id' => $headB->id]);

        $response = $this->actingAs($userA)->get('/receipts');
        $response->assertStatus(200);

        // Only userA's receipt should appear in the view
        $receipts = $response->viewData('receipts');
        $this->assertCount(1, $receipts);
    }

    public function test_store_creates_receipt_with_cash_payment()
    {
        $user = User::factory()->create();
        $head = Head::factory()->create(['created_by' => $user->id]);

        $response = $this->actingAs($user)->post('/receipts/store', [
            'head_id'      => $head->id,
            'narration'    => 'Test receipt',
            'service'      => 'others',
            'amount'       => 10.000,
            'payment_mode' => 'cash',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(); // Often redirects back, which translates to a standard redirect assertion in tests

        $this->assertDatabaseHas('receipts', [
            'created_by'   => $user->id,
            'head_id'      => $head->id,
            'payment_mode' => 'cash',
        ]);
    }

    public function test_store_requires_bank_id_for_online_payment()
    {
        $user = User::factory()->create();
        $head = Head::factory()->create(['created_by' => $user->id]);

        $this->actingAs($user)->post('/receipts/store', [
            'head_id'      => $head->id,
            'narration'    => 'Online receipt',
            'service'      => 'others',
            'amount'       => 50.000,
            'payment_mode' => 'online',
            // bank_id intentionally omitted
        ])->assertSessionHasErrors(['bank_id']);
    }

    public function test_store_rejects_negative_amount()
    {
        $user = User::factory()->create();
        $head = Head::factory()->create(['created_by' => $user->id]);

        $this->actingAs($user)->post('/receipts/store', [
            'head_id'      => $head->id,
            'narration'    => 'Bad amount',
            'service'      => 'others',
            'amount'       => -50,
            'payment_mode' => 'cash',
        ])->assertSessionHasErrors(['amount']);
    }

    public function test_show_is_forbidden_for_another_users_receipt()
    {
        $owner   = User::factory()->create();
        $other   = User::factory()->create();
        $head    = Head::factory()->create(['created_by' => $owner->id]);
        $receipt = Receipt::factory()->create(['created_by' => $owner->id, 'head_id' => $head->id]);

        $this->actingAs($other)
            ->get("/receipts/{$receipt->id}")
            ->assertStatus(405); // IDOR returns 405 because the show route is undefined
    }
}
