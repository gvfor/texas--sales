<?php

namespace App\Services;

use App\Models\Receipt;
use App\Models\Head;
use App\Models\CashInHand;
use App\Models\FlightBooking;
use App\Models\HotelBooking;
use App\Models\Transportation;
use App\Models\SalesVisaApplicant;
use App\Models\HolidayPackage;
use App\Models\VfsAppointment;
use App\Models\OtherService;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingPaymentService
{
    protected $accountsService;
    protected $ledgerService;

    public function __construct(AccountsApiService $accountsService, HeadLedgerService $ledgerService)
    {
        $this->accountsService = $accountsService;
        $this->ledgerService = $ledgerService;
    }

    /**
     * Allocate the funds from a verified (success) receipt to the specified service/booking.
     * Also updates internal balances (Head balance, CashInHand) and external Agent balance.
     */
    public function allocateReceipt(Receipt $receipt)
    {
        // Prevent double allocation
        $alreadyPosted = \App\Models\HeadLedger::where('service_type', 'receipt')
            ->where('service_id', $receipt->id)
            ->exists();

        if ($alreadyPosted) {
            Log::warning("allocateReceipt() called more than once for Receipt ID: {$receipt->id}. Skipping.");
            return;
        }

        if ($receipt->status !== 'success') {
            Log::warning("allocateReceipt() called on non-success Receipt ID: {$receipt->id}. Status: {$receipt->status}. Skipping.");
            return;
        }

        return DB::transaction(function () use ($receipt) {
            // 1. Internal Accounting: CashInHand for cash payments
            if ($receipt->payment_mode === 'cash') {
                CashInHand::updateOrCreate(
                    ['user_id' => $receipt->created_by],
                    ['amount' => DB::raw('amount + ' . $receipt->amount)]
                );
            }

            // 2. Internal Accounting: Local Head Balance / Wallet
            if (!empty($receipt->head_id)) {
                if ($receipt->service !== 'wallet_deposit') {
                    try {
                        $this->ledgerService->recordTransaction(
                            $receipt->head_id,
                            'Receipt',
                            $receipt->id,
                            0,                    // debit
                            $receipt->amount,     // credit
                            'Payment Verified: ' . $receipt->receipt_id,
                            $receipt->payment_mode
                        );
                        Log::info("Receipt {$receipt->receipt_id} verified: Head ledger credited.");
                    } catch (\Exception $e) {
                        Log::error("Ledger credit failed for Receipt {$receipt->receipt_id}: " . $e->getMessage());
                    }
                } else {
                    $head = Head::find($receipt->head_id);
                    if ($head) {
                        $head->increment('wallet', $receipt->amount);
                        Log::info("Receipt {$receipt->receipt_id} verified: Head {$receipt->head_id} wallet incremented.");
                    }
                }
            }

            // 3. External Accounting: Sync with Accounts Portal for Agents
            if (!empty($receipt->agent_id)) {
                try {
                    if ($receipt->service === 'wallet_deposit') {
                        $this->accountsService->updateAgentWallet($receipt->agent_id, $receipt->amount);
                        Log::info("Receipt {$receipt->receipt_id} verified: External Agent {$receipt->agent_id} wallet incremented.");
                    } else {
                        $this->accountsService->updateAgentBalance($receipt->agent_id, -$receipt->amount);
                        Log::info("Receipt {$receipt->receipt_id} verified: External Agent {$receipt->agent_id} balance decremented.");
                    }
                } catch (\Exception $e) {
                    Log::error("External Agent sync failed for Receipt {$receipt->receipt_id}: " . $e->getMessage());
                }
            }

            // 4. Service Allocation (Update paid_amount on bookings)
            if ($receipt->service && $receipt->service !== 'wallet_deposit') {
                $this->applyAllocation($receipt);
            }

            return true;
        });
    }

    /**
     * Reverse the effects of a receipt (for deletion or demotion from success)
     */
    public function reverseReceipt(Receipt $receipt)
    {
        return DB::transaction(function () use ($receipt) {
            // 1. Revert CashInHand
            if ($receipt->payment_mode === 'cash') {
                CashInHand::where('user_id', $receipt->created_by)
                    ->decrement('amount', $receipt->amount);
            }

            // 2. Revert Local Balance
            if (!empty($receipt->head_id)) {
                $head = Head::find($receipt->head_id);
                if ($head) {
                    if ($receipt->service !== 'wallet_deposit') {
                        $head->increment('balance', $receipt->amount); // Legacy column, if still used
                        // Note: ideally we would delete/revert the ledger entry too.
                    } else {
                        $head->decrement('wallet', $receipt->amount);
                    }
                }
            }

            // 3. Revert External Balance (Accounts Portal)
            if (!empty($receipt->agent_id)) {
                try {
                    if ($receipt->service === 'wallet_deposit') {
                        $this->accountsService->updateAgentWallet($receipt->agent_id, -$receipt->amount);
                    } else {
                        $this->accountsService->updateAgentBalance($receipt->agent_id, $receipt->amount);
                    }
                } catch (\Exception $e) {
                    Log::error("External Agent reversal failed for Receipt {$receipt->receipt_id}: " . $e->getMessage());
                }
            }

            // 4. Revert Booking Allocation
            if ($receipt->service && $receipt->service !== 'wallet_deposit') {
                $this->revertAllocation($receipt);
            }

            return true;
        });
    }


    private function applyAllocation(Receipt $receipt)
    {
        $remaining = (float)$receipt->amount;
        
        // Prioritize specific booking if linked
        if ($receipt->booking_id) {
            $booking = $this->getBookingModel($receipt->service, $receipt->booking_id);
            if ($booking) {
                $this->processSingleAllocation($booking, $receipt->service, $remaining);
                return;
            }
        }

        // Otherwise find outstanding bookings for Head or Agent
        $bookings = $this->getOutstandingBookings($receipt->service, $receipt->head_id, $receipt->agent_id);

        foreach ($bookings as $booking) {
            if ($remaining <= 0.001) break;
            $remaining = $this->processSingleAllocation($booking, $receipt->service, $remaining);
        }
    }

    private function processSingleAllocation($booking, $service, $amount)
    {
        $outstanding = $this->calculateBookingOutstanding($booking, $service);
        $pay = min($amount, $outstanding);

        if ($pay > 0.001) {
            $booking->advance_paid_amount = ((float)($booking->advance_paid_amount ?? 0)) + $pay;
            $booking->balance_amount = max(0, ((float)($booking->balance_amount ?? 0)) - $pay);
            $booking->save();

            // Sync Parent Application if this is a Visa Applicant
            if ($service === 'visas' && $booking instanceof \App\Models\SalesVisaApplicant && $booking->application) {
                $app = $booking->application;
                $app->advance_paid_amount = ((float)($app->advance_paid_amount ?? 0)) + $pay;
                $app->balance_amount = max(0, ((float)($app->balance_amount ?? 0)) - $pay);
                $app->save();
                Log::info("Synced payment to Parent Visa Application {$app->id} for Applicant {$booking->id}");
            }
            
            return $amount - $pay;
        }
        return $amount;
    }

    private function revertAllocation(Receipt $receipt)
    {
        if ($receipt->booking_id) {
            $booking = $this->getBookingModel($receipt->service, $receipt->booking_id);
            if ($booking) {
                $amountToRevert = (float)$receipt->amount;
                $booking->advance_paid_amount = max(0, ((float)($booking->advance_paid_amount ?? 0)) - $amountToRevert);
                $booking->balance_amount = ((float)($booking->balance_amount ?? 0)) + $amountToRevert;
                $booking->save();

                // Sync Parent Application reversal if Visa
                if ($receipt->service === 'visas' && $booking instanceof \App\Models\SalesVisaApplicant && $booking->application) {
                    $app = $booking->application;
                    $app->advance_paid_amount = max(0, ((float)($app->advance_paid_amount ?? 0)) - $amountToRevert);
                    $app->balance_amount = ((float)($app->balance_amount ?? 0)) + $amountToRevert;
                    $app->save();
                    Log::info("Reverted payment on Parent Visa Application {$app->id} for Applicant {$booking->id}");
                }
            }
        }
    }

    public function calculateBookingOutstanding($booking, $service)
    {
        return (float)($booking->balance_amount ?? 0);
    }

    public function calculateTotalOutstanding($service, $headId = null, $agentId = null)
    {
        $bookings = $this->getOutstandingBookings($service, $headId, $agentId);
        $total = 0;
        foreach ($bookings as $booking) {
            $total += $this->calculateBookingOutstanding($booking, $service);
        }
        return $total;
    }

    public function getOutstandingBookings($service, $headId = null, $agentId = null)
    {
        $query = $this->getServiceQuery($service);
        if (!$query) return collect();

        if ($headId) {
            $head = Head::find($headId);
            if ($head) {
                if ($service === 'holidays' || $service === 'vfs') {
                    $query->where('head_id', $head->id);
                } else {
                    $query->where(function($q) use ($head) {
                        $q->where('head_id', $head->id)
                          ->orWhere('care_of', $head->name);
                    });
                }
            }
        } elseif ($agentId) {
            if ($service === 'visas') {
                $query->whereHas('application', function($q) use ($agentId) {
                    $q->where('agent_id', $agentId);
                });
            } else {
                $query->where('agent_id', $agentId);
            }
        }

        // Common outstanding filter
        $query->where('balance_amount', '>', 0);

        return $query->oldest()->get();
    }

    private function getServiceQuery($service)
    {
        switch ($service) {
            case 'flights':         return FlightBooking::query();
            case 'hotels':          return HotelBooking::query();
            case 'transportations': return Transportation::query();
            case 'visas':           return SalesVisaApplicant::query();
            case 'holidays':        return HolidayPackage::query();
            case 'vfs':             return VfsAppointment::query();
            case 'others':          return OtherService::query();
            default:                return null;
        }
    }

    private function getBookingModel($service, $id)
    {
        $map = [
            'flights'         => \App\Models\FlightBooking::class,
            'hotels'          => \App\Models\HotelBooking::class,
            'transportations' => \App\Models\Transportation::class,
            'visas'           => \App\Models\SalesVisaApplicant::class,
            'holidays'        => \App\Models\HolidayPackage::class,
            'vfs'             => \App\Models\VfsAppointment::class,
            'others'          => \App\Models\OtherService::class,
        ];
        return isset($map[$service]) ? $map[$service]::find($id) : null;
    }

    /**
     * Re-calculate the absolute balance (debt) for a head by auditing all bookings and receipts.
     */
    public function syncHeadBalance(Head $head)
    {
        return DB::transaction(function () use ($head) {
            $totalCost = 0;
            $services = ['flights', 'hotels', 'transportations', 'visas', 'holidays', 'vfs', 'others'];

            foreach ($services as $service) {
                $query = $this->getServiceQuery($service);
                if (!$query) continue;

                // Filter by head (owner of the booking)
                if ($service === 'holidays' || $service === 'vfs') {
                    $query->where('head_id', $head->id);
                } else {
                    $query->where(function($q) use ($head) {
                        $q->where('head_id', $head->id)
                          ->orWhere('care_of', $head->name);
                    });
                }

                $totalCost += (float)$query->sum('payable_amount');
            }

            // Sum all verified/success receipts (excluding wallet deposits into the wallet)
            $totalPaid = Receipt::where('head_id', $head->id)
                ->where('status', 'success')
                ->where('service', '!=', 'wallet_deposit')
                ->sum('amount');

            $newBalance = (float)$totalCost - (float)$totalPaid;
            $head->balance = $newBalance;
            $head->save();

            Log::info("Sync complete for Head {$head->id}: Total Cost={$totalCost}, Total Paid={$totalPaid}, New Balance={$newBalance}");
            return $newBalance;
        });
    }
}
