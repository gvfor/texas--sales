<?php

namespace App\Services;

use App\Models\FlightBooking;

class FlightBookingApiQueryService
{
    /**
     * Build a paginated list of flight bookings with optional filters.
     *
     * @param  array $filters  Keys: user_id, status, ids
     * @param  int   $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function list(array $filters, int $perPage = 20)
    {
        $query = FlightBooking::with(['user', 'passengers'])->latest();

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
     * Find a single booking by ID (with relations), or return null.
     *
     * @return FlightBooking|null
     */
    public function find(int $id)
    {
        return FlightBooking::with(['user', 'passengers'])->find($id);
    }

    /**
     * Paginated pending bookings.
     *
     * @param  array $filters  Keys: user_id
     * @param  int   $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function listPending(array $filters, int $perPage = 20)
    {
        $query = FlightBooking::with(['user', 'passengers' => function ($q) {
            $q->select('*');
        }])->where('payment_status', 'pending')->latest();

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        return $query->paginate($perPage);
    }


    /**
     * Update the payment_status of a booking, optionally recording in-house cost & profit.
     * If status === 'paid' and cost > 0, calculates profit from passengers sum and credits salesman.
     *
     * @return FlightBooking|null
     */
    public function updatePaymentStatus(int $id, string $status, ?string $paymentReference, ?float $cost)
    {
        $booking = FlightBooking::with('passengers')->find($id);
        if (!$booking) {
            return null;
        }

        $oldStatus = $booking->payment_status;

        $data = [
            'payment_status'    => $status,
            'payment_reference' => $paymentReference,
        ];

        $booking->update($data);

        // Defer credit ledger recording until accountant approves
        if ($booking->payment_method === 'credit' && !in_array($oldStatus, ['success', 'paid']) && in_array($status, ['success', 'paid'])) {
            app(\App\Services\FlightBookingService::class)->processDeferredCreditLedger($booking->id);
        }

        // In-house profit calculation: only when status = success/collected and cost provided.
        // IMPORTANT: Skip if booking is in-house, as InHouseCostSyncController handles that.
        if (in_array($status, ['success', 'collected']) && $cost !== null && $cost > 0 && !$booking->is_inhouse) {
            $totalAmount = $booking->passengers->sum('payable_amount');
            $profit      = $totalAmount - $cost;

            if ($booking->user) {
                $booking->user->addProfit($profit);
            }
        }

        if ($booking->user) {
            $booking->user->notify(new \App\Notifications\ServiceStatusUpdated(
                'Flight Booking Payment Update',
                "Flight Booking #{$booking->id} payment status updated to " . ucfirst($status) . ". Check Accounts Portal for details.",
                "/flight-bookings/{$booking->id}"
            ));
        }

        return $booking;
    }
}
