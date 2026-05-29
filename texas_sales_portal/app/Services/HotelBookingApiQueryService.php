<?php

namespace App\Services;

use App\Models\HotelBooking;

class HotelBookingApiQueryService
{
    /**
     * Paginated list with optional filters.
     *
     * @param  array $filters  Keys: user_id, status, ids
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function list(array $filters, int $perPage = 20)
    {
        $query = HotelBooking::with(['user'])->select('*')->latest();

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('payment_status', $filters['status']);
        }
        if (!empty($filters['ids'])) {
            $query->whereIn('id', explode(',', $filters['ids']));
        }

        return $query->paginate($perPage);
    }

    /**
     * @return HotelBooking|null
     */
    public function find(int $id)
    {
        return HotelBooking::with(['user'])->find($id);
    }

    /**
     * Paginated pending bookings.
     */
    public function listPending(array $filters, int $perPage = 20)
    {
        $query = HotelBooking::with(['user'])->select('*')
            ->where('payment_status', 'pending')->latest();

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        return $query->paginate($perPage);
    }


    /**
     * Update payment status; if paid+cost, compute and record profit.
     *
     * @return HotelBooking|null
     */
    public function updatePaymentStatus(int $id, string $status, ?string $paymentReference, ?float $cost)
    {
        $booking = HotelBooking::with('user')->find($id);
        if (!$booking) {
            return null;
        }

        $oldStatus = $booking->payment_status;

        $data = [
            'payment_status'    => $status,
            'payment_reference' => $paymentReference,
        ];

        // Profit calculation: only when status = success/collected and cost provided.
        // Skip if booking is in-house, as InHouseCostSyncController handles that.
        if (in_array($status, ['success', 'collected']) && $cost !== null && $cost > 0 && !$booking->is_inhouse) {
            $profit         = $booking->payable_amount - $cost;
            $data['expected_supplier_cost'] = $cost;
            $data['profit']        = $profit;

            if ($booking->user) {
                $booking->user->addProfit($profit);
            }
        }

        $booking->update($data);

        // Defer credit ledger recording until accountant approves
        if ($booking->payment_method === 'credit' && !in_array($oldStatus, ['success', 'paid']) && in_array($status, ['success', 'paid'])) {
            app(\App\Services\HotelBookingService::class)->processDeferredCreditLedger($booking->id);
        }

        if ($booking->user) {
            $booking->user->notify(new \App\Notifications\ServiceStatusUpdated(
                'Hotel Booking Payment Update',
                "Hotel Booking #{$booking->id} payment status updated to " . ucfirst($status) . ". Check Accounts Portal for details.",
                "/hotel-bookings/{$booking->id}"
            ));
        }

        return $booking;
    }
}
