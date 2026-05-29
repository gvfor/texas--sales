<?php

namespace App\Services;

use App\Models\Head;
use App\Models\HeadLedger;
use Illuminate\Support\Facades\DB;

class HeadLedgerService
{
    /**
     * Record a transaction in the head ledger.
     *
     * @param int $headId
     * @param string $serviceType (Flight, Hotel, etc.)
     * @param int $serviceId
     * @param float $debit (Booking Amount)
     * @param float $credit (Payment Amount)
     * @param string|null $description
     * @return HeadLedger
     */
    public function recordTransaction($headId, $serviceType, $serviceId, $debit = 0.000, $credit = 0.000, $description = null, $paymentMethod = null)
    {
        return DB::transaction(function () use ($headId, $serviceType, $serviceId, $debit, $credit, $description, $paymentMethod) {
            $head = Head::findOrFail($headId);

            // Create ledger entry
            $ledger = HeadLedger::create([
                'head_id' => $headId,
                'service_type' => $serviceType,
                'service_id' => $serviceId,
                'debit' => $debit,
                'credit' => $credit,
                'description' => $description,
            ]);

            // If payment method is wallet, deduct from wallet balance
            if ($paymentMethod === 'wallet' && $credit > 0) {
                $head->wallet = (float)($head->wallet ?? 0) - (float)$credit;
            }

            // Update Head's current balance
            // balance_amount = total_debits - total_credits
            // Note: In accounting, debit increases asset, but for a customer/head,
            // debit is what THEY OWE US (increase in balance_amount).
            // credit is what THEY PAID US (decrease in balance_amount).
            $diff = ($debit - $credit);
            $head->balance_amount += $diff;
            $head->balance += $diff; // Keep both in sync
            $head->save();

            return $ledger;
        });
    }

    /**
     * Re-calculate head balance from ledger history.
     *
     * @param int $headId
     * @return float
     */
    public function recalcBalance($headId)
    {
        return DB::transaction(function () use ($headId) {
            $head = Head::findOrFail($headId);

            $totals = HeadLedger::where('head_id', $headId)
                ->selectRaw('SUM(debit) as total_debit, SUM(credit) as total_credit')
                ->first();

            $balance = ($totals->total_debit ?? 0) - ($totals->total_credit ?? 0);

            $head->balance_amount = $balance;
            $head->balance = $balance; // Keep both in sync
            $head->save();

            return $balance;
        });
    }
}
