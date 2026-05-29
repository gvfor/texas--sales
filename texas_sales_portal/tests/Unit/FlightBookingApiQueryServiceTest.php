<?php

namespace Tests\Unit;

use App\Models\FlightBooking;
use App\Models\User;
use App\Services\FlightBookingApiQueryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FlightBookingApiQueryServiceTest extends TestCase
{
    use RefreshDatabase;

    /** @var FlightBookingApiQueryService */
    protected $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new FlightBookingApiQueryService();
        Notification::fake();
    }

    // -------------------------------------------------------------------------
    // list()
    // -------------------------------------------------------------------------

    public function test_list_returns_all_bookings_paginated()
    {
        FlightBooking::factory()->count(3)->create();

        $paginator = $this->service->list([]);
        $this->assertCount(3, $paginator->items());
    }

    public function test_list_filters_by_user_id()
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        FlightBooking::factory()->create(['user_id' => $userA->id]);
        FlightBooking::factory()->create(['user_id' => $userB->id]);

        $result = $this->service->list(['user_id' => $userA->id]);
        $this->assertCount(1, $result->items());
    }

    public function test_list_filters_by_status()
    {
        FlightBooking::factory()->create(['processing_status' => 'pending']);
        FlightBooking::factory()->create(['processing_status' => 'success']);

        $result = $this->service->list(['status' => 'pending']);
        $this->assertCount(1, $result->items());
    }

    // -------------------------------------------------------------------------
    // find()
    // -------------------------------------------------------------------------

    public function test_find_returns_booking()
    {
        $booking = FlightBooking::factory()->create();
        $found = $this->service->find($booking->id);
        $this->assertNotNull($found);
        $this->assertEquals($booking->id, $found->id);
    }

    public function test_find_returns_null_for_missing_booking()
    {
        $this->assertNull($this->service->find(9999));
    }

    // -------------------------------------------------------------------------
    // listPending()
    // -------------------------------------------------------------------------

    public function test_list_pending_returns_only_pending_bookings()
    {
        FlightBooking::factory()->create(['processing_status' => 'pending']);
        FlightBooking::factory()->create(['processing_status' => 'success']);

        $result = $this->service->listPending([]);
        $this->assertCount(1, $result->items());
        $this->assertEquals('pending', $result->items()[0]->processing_status);
    }

    // -------------------------------------------------------------------------
    // updateProcessingStatus()
    // -------------------------------------------------------------------------

    public function test_update_processing_status_returns_null_for_missing_booking()
    {
        $this->assertNull($this->service->updateProcessingStatus(9999, 'success'));
    }

    public function test_update_processing_status_updates_and_notifies()
    {
        $user    = User::factory()->create();
        $booking = FlightBooking::factory()->create([
            'user_id'           => $user->id,
            'processing_status' => 'pending',
        ]);

        $updated = $this->service->updateProcessingStatus($booking->id, 'success');

        $this->assertNotNull($updated);
        $this->assertEquals('success', $updated->fresh()->processing_status);
        Notification::assertSentTo($user, \App\Notifications\ServiceStatusUpdated::class);
    }

    // -------------------------------------------------------------------------
    // updatePaymentStatus()
    // -------------------------------------------------------------------------

    public function test_update_payment_status_returns_null_for_missing()
    {
        $this->assertNull($this->service->updatePaymentStatus(9999, 'paid', null, null));
    }

    public function test_update_payment_status_updates_status()
    {
        $booking = FlightBooking::factory()->create(['payment_status' => 'pending']);
        $updated = $this->service->updatePaymentStatus($booking->id, 'paid', null, null);

        $this->assertEquals('paid', $updated->fresh()->payment_status);
    }
}
