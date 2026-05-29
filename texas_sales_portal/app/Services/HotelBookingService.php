<?php

namespace App\Services;

use App\Models\Head;
use App\Models\HotelBooking;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class HotelBookingService
{
    /**
     * @var AccountsApiService
     */
    protected $accountsService;

    /**
     * @var \App\Services\HeadLedgerService
     */
    protected $ledgerService;

    public function __construct(AccountsApiService $accountsService, \App\Services\HeadLedgerService $ledgerService)
    {
        $this->accountsService = $accountsService;
        $this->ledgerService = $ledgerService;
    }

    public function getCreateFormData(int $userId): array
    {
        return [
            'heads'       => Head::where('status', 'active')->where('type', 'customer')->where('created_by', $userId)->get(),
            'suppliers'   => $this->accountsService->getSuppliers('hotel_booking'),
            'agents'      => $this->accountsService->getAgents($userId),
            'allCountries'=> config('countries'),
            'banks'       => $this->accountsService->getBanks(),
        ];
    }

    public function listForUser(int $userId)
    {
        return HotelBooking::where('user_id', $userId)->with('head')->latest()->get();
    }

    /**
     * Create a new Hotel Booking inside a DB transaction.
     *
     * @throws \Exception
     */
    public function createBooking(int $userId, array $data): HotelBooking
    {
        return DB::transaction(function () use ($userId, $data) {

            $isInHouse            = ($data['is_inhouse'] == '1');
            $expectedSupplierCost = $isInHouse ? 0 : ($data['expected_supplier_cost'] ?? 0);
            $supplierId           = $isInHouse ? null : ($data['supplier_id'] ?? null);
            $supplierName         = $isInHouse ? null : $this->accountsService->getSupplierName($supplierId, 'hotel_booking');
            $paymentMethod = $data['payment_method'];

            $payableAmount = (float)($data['amount'] ?? 0);
            // If payment method is wallet, cash, or online, we settle the full amount immediately.
            $advancePaid = in_array($paymentMethod, ['wallet', 'cash', 'online']) ? $payableAmount : 0;

            $profit               = $isInHouse ? 0 : ($payableAmount - $expectedSupplierCost);

            $agentId = $data['agent_id'] ?? null;
            if ($data['client_type'] === 'agent' && empty($agentId) && !empty($data['agent'])) {
                $agent = $this->accountsService->getAgentByName($data['agent']);
                $agentId = $agent['id'] ?? null;
            }

            $booking = HotelBooking::create([
                'user_id'               => $userId,
                'head_id'               => $data['head_id'] ?? null,
                'prefix'                => $data['prefix'] ?? null,
                'guest_name'            => $data['guest_name'],
                'client_type'           => $data['client_type'],
                'care_of'               => $data['care_of'] ?? null,
                'agent'                 => $data['agent'] ?? null,
                'agent_id'              => $agentId,
                'is_inhouse'            => $isInHouse,
                'supplier_id'           => $supplierId,
                'supplier_name'         => $supplierName,
                'expected_supplier_cost'=> $expectedSupplierCost,
                'profit'                => $profit,
                'country'               => $data['country'],
                'days'                  => $data['days'],
                'check_in_date'         => $data['check_in_date'] ?? null,
                'payable_amount'        => $payableAmount,
                'advance_paid_amount'   => $advancePaid,
                'balance_amount'        => $payableAmount - $advancePaid,
                'payment_method'        => $paymentMethod,
                'bank_id'               => $paymentMethod === 'online' ? ($data['bank_id'] ?? null) : null,
                'bank_name'             => $paymentMethod === 'online' ? ($data['bank_name'] ?? null) : null,
                'order_status'          => $data['order_status'],
                'payment_status'        => ($paymentMethod === 'wallet') ? 'success' : 'pending',
                'processing_status'     => 'pending',
                'payment_proof'         => $data['payment_proof'] ?? null,
            ]);

            // 4. Handle Wallet and Balance (Ledger)
            $targetHeadId = $data['head_id'] ?? null;

            if ($data['client_type'] === 'agent' && !empty($agentId)) {
                $agentCode = 'AGT-' . str_pad($agentId, 3, '0', STR_PAD_LEFT);
                $agentHead = \App\Models\Head::where('user_id', $agentCode)->first();
                if ($agentHead) {
                    $targetHeadId = $agentHead->id;
                    $booking->head_id = $targetHeadId;
                    $booking->save();
                }

                if ($paymentMethod !== 'credit') {
                    // Still update external agent balance
                    $this->accountsService->updateAgentBalance($agentId, $payableAmount - $advancePaid);

                    // Sync wallet deduction to external portal if paid via wallet
                    if ($paymentMethod === 'wallet') {
                        $this->accountsService->updateAgentWallet($agentId, -$payableAmount);
                        Log::info("Hotel Booking: Synced external wallet deduction for Agent {$agentId}");
                    }
                }
            }

            if (!empty($targetHeadId)) {
                if ($paymentMethod !== 'credit') {
                    // Record Transaction in Head Ledger (Debit: Full Amount, Credit: Advance Paid)
                    $this->ledgerService->recordTransaction(
                        $targetHeadId,
                        'Hotel',
                        $booking->id,
                        $payableAmount,
                        $advancePaid,
                        "Hotel Booking: " . $booking->booking_ref,
                        $paymentMethod
                    );
                }
            }

            // Salesman profit (external only)
            if (!$isInHouse && $profit > 0) {
                $user = User::find($userId);
                if ($user) {
                    $user->addProfit($profit);
                }
            }

            return $booking;
        });
    }

    public function findForUser(HotelBooking $hotelBooking, int $userId): HotelBooking
    {
        if ($hotelBooking->user_id !== $userId) {
            abort(403);
        }
        return $hotelBooking->load('head');
    }

    private function creditDueBalance(array $data, float $dueAmount, int $userId): void
    {
        if ($dueAmount <= 0) return;

        if ($data['client_type'] === 'customer') {
            $head = $this->findHead($data, $userId);
            if ($head) {
                $head->increment('balance', $dueAmount);
            }
        } elseif ($data['client_type'] === 'agent' && !empty($data['agent_id'])) {
            $this->accountsService->updateAgentBalance($data['agent_id'], $dueAmount);
        }
    }

    private function findHead(array $data, int $userId): ?Head
    {
        if ($data['client_type'] === 'customer' && !empty($data['care_of'])) {
            return Head::where('created_by', $userId)->get()->first(function ($h) use ($data) {
                return $h->name === $data['care_of'];
            });
        }
        return null;
    }

    public function processDeferredCreditLedger(int $bookingId)
    {
        $booking = HotelBooking::find($bookingId);
        if (!$booking || $booking->payment_method !== 'credit') return;

        $payableAmount = $booking->payable_amount;
        $advancePaid = 0; // Credit always has 0 advance paid

        $targetHeadId = $booking->head_id;
        $agentId = $booking->agent_id;

        if ($booking->client_type === 'agent' && !empty($agentId)) {
            $this->accountsService->updateAgentBalance($agentId, (float)$payableAmount);
        }

        if (!empty($targetHeadId)) {
            $this->ledgerService->recordTransaction(
                $targetHeadId,
                'Hotel',
                $booking->id,
                (float)$payableAmount,
                (float)$advancePaid,
                "Hotel Booking: " . $booking->booking_ref,
                'credit'
            );
        }
    }
}
