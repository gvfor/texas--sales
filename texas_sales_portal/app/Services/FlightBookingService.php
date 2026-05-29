<?php

namespace App\Services;

use App\Models\FlightBooking;
use App\Models\Head;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FlightBookingService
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
            'heads'    => Head::where('status', 'active')->where('type', 'customer')->where('created_by', $userId)->get(),
            'suppliers'=> $this->accountsService->getSuppliers('flight_ticket'),
            'agents'   => $this->accountsService->getAgents($userId),
            'banks'    => $this->accountsService->getBanks(),
        ];
    }

    public function listForUser(int $userId)
    {
        return FlightBooking::where('user_id', $userId)->with('passengers', 'head')->latest()->get();
    }

    /**
     * Create a new Flight Booking with passengers inside a DB transaction.
     * NOTE: The original controller used dd() in the catch — replaced with a proper exception throw.
     *
     * @throws \Exception
     */
    public function createBooking(int $userId, array $data): FlightBooking
    {
        return DB::transaction(function () use ($userId, $data) {

            $isInHouse  = ($data['is_inhouse'] == '1');
            $supplierId = $isInHouse ? null : ($data['supplier_id'] ?? null);
            $supplierName = $isInHouse ? null : $this->accountsService->getSupplierName($supplierId, 'flight_ticket');

            $paymentMethod = $data['payment_method'];

            $totalPayable = (float)collect($data['passengers'])->sum('amount');
            
            // If payment method is wallet, cash, or online, we settle the full amount immediately.
            // Otherwise, it starts at 0 and waits for a Receipt allocation.
            $advancePaid = in_array($paymentMethod, ['wallet', 'cash', 'online']) ? $totalPayable : 0;

            // 1. Create the booking header
            $agentId = $data['agent_id'] ?? null;
            if ($data['client_type'] === 'agent' && empty($agentId) && !empty($data['agent'])) {
                $agent = $this->accountsService->getAgentByName($data['agent']);
                $agentId = $agent['id'] ?? null;
            }

            $booking = FlightBooking::create([
                'user_id'           => $userId,
                'head_id'           => $data['head_id'] ?? null,
                'client_type'       => $data['client_type'],
                'agent'             => $data['agent'] ?? null,
                'agent_id'          => $agentId,
                'care_of'           => $data['care_of'] ?? null,
                'from_location'     => $data['from_location'],
                'to_location'       => $data['to_location'],
                'payment_method'    => $paymentMethod,
                'bank_id'           => $paymentMethod === 'online' ? ($data['bank_id'] ?? null) : null,
                'bank_name'         => $paymentMethod === 'online' ? ($data['bank_name'] ?? null) : null,
                'payment_status'    => ($paymentMethod === 'wallet') ? 'success' : 'pending',
                'processing_status' => 'success',
                'payable_amount'    => $totalPayable,
                'advance_paid_amount' => $advancePaid,
                'balance_amount'    => $totalPayable - $advancePaid,
                'payment_proof'      => $data['payment_proof'] ?? null,
            ]);

            // 2. Create passengers
            foreach ($data['passengers'] as $passenger) {
                $expectedSupplierCost = $isInHouse ? 0 : ($passenger['expected_supplier_cost'] ?? 0);
                $profit = $isInHouse ? 0 : ($passenger['amount'] - $expectedSupplierCost);

                $booking->passengers()->create([
                    'prefix'                => $passenger['prefix'] ?? null,
                    'passenger_name'        => $passenger['passenger_name'] ?? null,
                    'payable_amount'        => $passenger['amount'] ?? 0,
                    'is_inhouse'            => $isInHouse,
                    'supplier_id'           => $supplierId,
                    'supplier_name'         => $supplierName,
                    'expected_supplier_cost'=> $expectedSupplierCost,
                    'profit'                => $profit,
                ]);
            }

            // 3. Handle Wallet and Balance (Ledger)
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
                    $this->accountsService->updateAgentBalance($agentId, $totalPayable - $advancePaid);

                    // Sync wallet deduction to external portal if paid via wallet
                    if ($paymentMethod === 'wallet') {
                        $this->accountsService->updateAgentWallet($agentId, -$totalPayable);
                        Log::info("Flight Booking: Synced external wallet deduction for Agent {$agentId}");
                    }
                }
            }

            if (!empty($targetHeadId)) {
                if ($paymentMethod !== 'credit') {
                    // Record Transaction in Head Ledger (Debit: Full Amount, Credit: Advance Paid)
                    $this->ledgerService->recordTransaction(
                        $targetHeadId,
                        'Flight',
                        $booking->id,
                        $totalPayable,
                        $advancePaid, // Credit the ledger with the wallet amount if applicable
                        "Flight Booking: " . $booking->booking_ref,
                        $paymentMethod
                    );
                }
            }

            // 4. Salesman profit (external only)
            if (!$isInHouse) {
                $totalProfit = collect($data['passengers'])->reduce(function ($carry, $p) {
                    $cost = $p['expected_supplier_cost'] ?? 0;
                    return $carry + ($p['amount'] - $cost);
                }, 0);

                if ($totalProfit > 0) {
                    $user = User::find($userId);
                    if ($user) {
                        $user->addProfit($totalProfit);
                    }
                }
            }

            return $booking;
        });
    }

    public function findForUser(FlightBooking $booking, int $userId): FlightBooking
    {
        if ($booking->user_id !== $userId) {
            abort(403);
        }
        return $booking->load('passengers', 'head');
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
        $booking = FlightBooking::find($bookingId);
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
                'Flight',
                $booking->id,
                (float)$payableAmount,
                (float)$advancePaid,
                "Flight Booking: " . $booking->booking_ref,
                'credit'
            );
        }
    }
}
