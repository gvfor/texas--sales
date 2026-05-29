<?php

namespace App\Observers;

use App\Models\Receipt;
use App\Services\BookingPaymentService;
use Illuminate\Support\Facades\Log;

class ReceiptObserver
{
    protected $paymentService;

    public function __construct(BookingPaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Handle the Receipt "created" event.
     */
    public function created(Receipt $receipt)
    {
        // 1. If it's already success (e.g. Wallet payments created as success), apply it.
        // Also handle 'collected' for cash if that's considered finalized for balance.
        // Typically, we want to wait for 'success' (office verified).
        // Explicit allocation is now strictly handled by Controllers and API Services
        // to prevent double-firing. No automatic allocation on creation.
        
        // Note: For 'cash' mode, we might want to increment CashInHand even if pending.
        // But to solve the "before approval" issue, we only increment when confirmed as collected.
        // If we want to track salesman liability while pending, we could increment on creation.
        // Let's stick to 'success' for true balance reduction.
    }

    /**
     * Handle the Receipt "updated" event.
     */
    public function updated(Receipt $receipt)
    {
        $oldStatus = $receipt->getOriginal('status');
        $newStatus = $receipt->status;

        // 1. Transition to Success: Apply allocation (Handled Explicitly in Controllers)
        // 2. Transition AWAY from Success: Reverse allocation (Handled Explicitly in Controllers)
        // 3. Status modifications handled explicitly. No automatic logic here.
    }

    /**
     * Handle the Receipt "deleted" event.
     */
    public function deleted(Receipt $receipt)
    {
        // If a receipt is deleted, reversals should be done in the controller before deletion.
    }
}

