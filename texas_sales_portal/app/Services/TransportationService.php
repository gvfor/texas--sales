<?php

namespace App\Services;

use App\Models\Head;
use App\Models\Transportation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TransportationService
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
            'suppliers'=> $this->accountsService->getSuppliers('transportation'),
            'agents'   => $this->accountsService->getAgents($userId),
            'banks'    => $this->accountsService->getBanks(),
        ];
    }

    public function getEditFormData(int $userId): array
    {
        return [
            'heads'    => Head::where('status', 'active')->where('type', 'customer')->where('created_by', $userId)->get(),
            'suppliers'=> $this->accountsService->getSuppliers('transportation'),
            'agents'   => $this->accountsService->getAgents($userId),
        ];
    }

    public function listForUser(int $userId)
    {
        return Transportation::with('creator', 'head')->where('created_by', $userId)->latest()->get();
    }

    /**
     * Find a transportation record owned by the user, or fail.
     */
    public function findOwnedByUser(int $id, int $userId): Transportation
    {
        $transportation = Transportation::findOrFail($id);
        if ($transportation->created_by !== $userId) {
            abort(403);
        }
        return $transportation->load('head');
    }

    public function processDeferredCreditLedger(int $bookingId)
    {
        $transportation = Transportation::find($bookingId);
        if (!$transportation || $transportation->payment_method !== 'credit') return;

        $payableAmount = $transportation->payable_amount;
        $advancePaid = 0; // Credit always has 0 advance paid

        $targetHeadId = $transportation->head_id;
        $agentId = $transportation->agent_id;

        if ($transportation->client_type === 'agent' && !empty($agentId)) {
            $this->accountsService->updateAgentBalance($agentId, (float)$payableAmount);
        }

        if (!empty($targetHeadId)) {
            $this->ledgerService->recordTransaction(
                $targetHeadId,
                'Transportation',
                $transportation->id,
                (float)$payableAmount,
                (float)$advancePaid,
                "Transportation Booking: " . $transportation->booking_ref,
                'credit'
            );
        }
    }

    /**
     * Create a new Transportation booking inside a DB transaction.
     *
     * @throws \Exception
     */
    public function createBooking(int $userId, array $data): Transportation
    {
        return DB::transaction(function () use ($userId, $data) {

            $isInHouse            = ($data['is_inhouse'] == '1');
            $expectedSupplierCost = $isInHouse ? 0 : ($data['expected_supplier_cost'] ?? 0);
            $supplierId           = $isInHouse ? null : ($data['supplier_id'] ?? null);
            $supplierName         = $isInHouse ? null : $this->accountsService->getSupplierName($supplierId, 'transportation');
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

            $transportation = Transportation::create([
                'created_by'            => $userId,
                'head_id'               => $data['head_id'] ?? null,
                'prefix'                => $data['prefix'] ?? null,
                'client_type'           => $data['client_type'],
                'name'                  => $data['name'],
                'care_of'               => $data['care_of'] ?? null,
                'agent'                 => $data['agent'] ?? null,
                'agent_id'              => $agentId,
                'is_inhouse'            => $isInHouse,
                'supplier_id'           => $supplierId,
                'supplier_name'         => $supplierName,
                'expected_supplier_cost'=> $expectedSupplierCost,
                'profit'                => $profit,
                'pickup'                => $data['pickup'],
                'drop'                  => $data['drop'],
                'drop_date'             => $data['drop_date'],
                'drop_time'             => $data['drop_time'],
                'payable_amount'        => $payableAmount,
                'advance_paid_amount'   => $advancePaid,
                'balance_amount'        => $payableAmount - $advancePaid,
                'payment_method'        => $paymentMethod,
                'bank_id'               => $data['bank_id'] ?? null,
                'bank_name'             => $data['bank_name'] ?? null,
                'vehicle'               => $data['vehicle'] ?? null,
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
                    $transportation->head_id = $targetHeadId;
                    $transportation->save();
                }

                if ($paymentMethod !== 'credit') {
                    // Still update external agent balance
                    $this->accountsService->updateAgentBalance($agentId, $payableAmount - $advancePaid);

                    // Sync wallet deduction to external portal if paid via wallet
                    if ($paymentMethod === 'wallet') {
                        $this->accountsService->updateAgentWallet($agentId, -$payableAmount);
                        Log::info("Transportation: Synced external wallet deduction for Agent {$agentId}");
                    }
                }
            }

            if (!empty($targetHeadId)) {
                if ($paymentMethod !== 'credit') {
                    // Record Transaction in Head Ledger (Debit: Full Amount, Credit: Advance Paid)
                    $this->ledgerService->recordTransaction(
                        $targetHeadId,
                        'Transportation',
                        $transportation->id,
                        $payableAmount,
                        $advancePaid,
                        "Transportation Booking: " . $transportation->booking_ref,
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

            return $transportation;
        });
    }

    /**
     * Update status only.
     */
    public function updateStatus(Transportation $transportation, string $status): Transportation
    {
        $transportation->update(['processing_status' => $status]);
        return $transportation;
    }

    /**
     * One-time field edit (drop_date, drop_time, amount). Guard enforced by service.
     *
     * @throws \Exception if not pending or already edited
     */
    public function updateFields(Transportation $transportation, array $data): Transportation
    {
        if ($transportation->processing_status !== 'pending') {
            throw new \Exception('Cannot edit booking as it is not pending.');
        }
        if ($transportation->is_edited) {
            throw new \Exception('Booking has already been edited once. Further editing is restricted.');
        }

        $payableAmount = (float)($data['amount'] ?? $transportation->payable_amount);
        $advancePaid = (float)$transportation->advance_paid_amount;

        $transportation->update([
            'drop_date'      => $data['drop_date'],
            'drop_time'      => $data['drop_time'],
            'payable_amount' => $payableAmount,
            'balance_amount' => $payableAmount - $advancePaid,
            'is_edited'      => true,
        ]);

        return $transportation;
    }
}
