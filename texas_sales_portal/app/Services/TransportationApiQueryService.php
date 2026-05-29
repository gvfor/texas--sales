<?php

namespace App\Services;

use App\Models\Transportation;
use App\Models\User;

class TransportationApiQueryService
{
    public function list(array $filters, int $perPage = 20)
    {
        $query = Transportation::with(['creator'])->select('*')->latest();

        if (!empty($filters['user_id'])) {
            $query->where('created_by', $filters['user_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('payment_status', $filters['status']);
        }
        if (!empty($filters['ids'])) {
            $query->whereIn('id', explode(',', $filters['ids']));
        }

        return $query->paginate($perPage);
    }

    public function find(int $id)
    {
        return Transportation::with(['creator'])->find($id);
    }

    public function listPending(array $filters, int $perPage = 20)
    {
        $query = Transportation::with(['creator'])->select('*')
            ->where('payment_status', 'pending')->latest();

        if (!empty($filters['user_id'])) {
            $query->where('created_by', $filters['user_id']);
        }

        return $query->paginate($perPage);
    }


    /**
     * Update payment status and apply cost/profit calculation when cost is provided.
     * Transportation allows cost for ALL bookings (including in-house).
     * Handles profit increment and decrement correctly.
     *
     * @return Transportation|null
     */
    public function updatePaymentStatus(int $id, string $status, ?string $paymentReference, ?float $cost)
    {
        $booking = Transportation::find($id);
        if (!$booking) {
            return null;
        }

        $oldStatus = $booking->payment_status;

        $booking->payment_status    = $status;
        $booking->payment_reference = $paymentReference;

        if ($cost !== null && !$booking->is_inhouse) {
            $supplierCost     = $cost;
            $profit           = $booking->payable_amount - $supplierCost;
            $booking->expected_supplier_cost = $supplierCost;
            $booking->profit        = $profit;

            // Credit or debit salesman profit
            if ($profit > 0) {
                $user = User::find($booking->created_by);
                if ($user) {
                    $user->addProfit($profit);
                }
            } elseif ($profit < 0) {
                User::where('id', $booking->created_by)->decrement('profit_generated', abs($profit));
            }
        }

        $booking->save();
        $booking->refresh();

        // Defer credit ledger recording until accountant approves
        if ($booking->payment_method === 'credit' && !in_array($oldStatus, ['success', 'paid']) && in_array($status, ['success', 'paid'])) {
            app(\App\Services\TransportationService::class)->processDeferredCreditLedger($booking->id);
        }

        if ($booking->creator) {
            $booking->creator->notify(new \App\Notifications\ServiceStatusUpdated(
                'Transportation Payment Update',
                "Transportation Booking #{$booking->id} payment status updated to " . ucfirst($status) . ". Check Accounts Portal for details.",
                "/transportations/{$booking->id}"
            ));
        }

        return $booking;
    }
}
