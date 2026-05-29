<?php

namespace App\Services;

use App\Models\Head;
use App\Models\OtherService;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OtherServiceBookingService
{
    /**
     * @var AccountsApiService
     */
    protected $accountsService;
    protected $ledgerService;

    public function __construct(AccountsApiService $accountsService, HeadLedgerService $ledgerService)
    {
        $this->accountsService = $accountsService;
        $this->ledgerService = $ledgerService;
    }

    public function getCreateFormData(int $userId): array
    {
        return [
            'heads'    => Head::where('status', 'active')->where('type', 'customer')->where('created_by', $userId)->get(),
            'suppliers'=> $this->accountsService->getSuppliers('other_services'),
            'agents'   => $this->accountsService->getAgents($userId),
            'banks'    => $this->accountsService->getBanks(),
        ];
    }

    public function listForUser(int $userId)
    {
        return OtherService::with('creator')->where('created_by', $userId)->latest()->get();
    }

    /**
     * Create a new OtherService record inside a DB transaction.
     *
     * @throws \Exception
     */
    public function createService(int $userId, array $data): OtherService
    {
        return DB::transaction(function () use ($userId, $data) {

            $paymentMethod = $data['payment_method'];

            $payableAmount = (float)($data['amount'] ?? 0);
            // If payment method is wallet, cash, or online, we settle the full amount immediately.
            $advancePaid = in_array($paymentMethod, ['wallet', 'cash', 'online']) ? $payableAmount : 0;

            $isInHouse            = ($data['is_inhouse'] == '1');
            $expectedSupplierCost = $isInHouse ? 0 : ($data['expected_supplier_cost'] ?? 0);
            $supplierId           = $isInHouse ? null : ($data['supplier_id'] ?? null);
            $supplierName         = $isInHouse ? null : $this->accountsService->getSupplierName($supplierId, 'other_services');
            $profit               = $isInHouse ? 0 : ($payableAmount - $expectedSupplierCost);

            // Resolve care_of name from head
            $careOfName = null;
            if ($data['client_type'] === 'customer' && !empty($data['head_id'])) {
                $headRecord = Head::where('id', $data['head_id'])->where('created_by', $userId)->first();
                $careOfName = $headRecord ? $headRecord->name : null;
            }

            $agentId = $data['agent_id'] ?? null;
            if ($data['client_type'] === 'agent' && empty($agentId) && !empty($data['agent'])) {
                $agent = $this->accountsService->getAgentByName($data['agent']);
                $agentId = $agent['id'] ?? null;
            }

            $service = OtherService::create([
                'created_by'            => $userId,
                'prefix'                => $data['prefix'] ?? null,
                'client_type'           => $data['client_type'],
                'head_id'               => $data['head_id'] ?? null,
                'name'                  => $data['name'],
                'care_of'               => $careOfName,
                'agent'                 => $data['agent'] ?? null,
                'agent_id'              => $agentId,
                'is_inhouse'            => $isInHouse,
                'supplier_id'           => $supplierId,
                'supplier_name'         => $supplierName,
                'expected_supplier_cost'=> $expectedSupplierCost,
                'profit'                => $profit,
                'service_name'          => $data['service_name'],
                'narration'             => $data['narration'] ?? null,
                'payable_amount'        => $payableAmount,
                'advance_paid_amount'   => $advancePaid,
                'balance_amount'        => $payableAmount - $advancePaid,
                'payment_method'        => $paymentMethod,
                'bank_id'               => $paymentMethod === 'online' ? ($data['bank_id'] ?? null) : null,
                'bank_name'             => $paymentMethod === 'online' ? ($data['bank_name'] ?? null) : null,
                'payment_status'        => ($paymentMethod === 'wallet') ? 'success' : 'pending',
                'processing_status'     => $data['status'],
                'payment_proof'         => $data['payment_proof'] ?? null,
            ]);

            // 4. Handle Wallet and Balance (Ledger)
            $targetHeadId = $service->head_id;

            if ($service->client_type === 'agent' && !empty($agentId)) {
                $agentCode = 'AGT-' . str_pad($agentId, 3, '0', STR_PAD_LEFT);
                $agentHead = \App\Models\Head::where('user_id', $agentCode)->first();
                if ($agentHead) {
                    $targetHeadId = $agentHead->id;
                    $service->head_id = $targetHeadId;
                    $service->save();
                }

                if ($paymentMethod !== 'credit') {
                    // Still update external agent balance
                    $this->accountsService->updateAgentBalance($agentId, $service->payable_amount - $advancePaid);

                    // Sync wallet deduction to external portal if paid via wallet
                    if ($paymentMethod === 'wallet') {
                        $this->accountsService->updateAgentWallet($agentId, -$service->payable_amount);
                        Log::info("Other Service: Synced external wallet deduction for Agent {$agentId}");
                    }
                }
            }

            if (!empty($targetHeadId)) {
                if ($paymentMethod !== 'credit') {
                    $this->ledgerService->recordTransaction(
                        $targetHeadId,
                        'Other',
                        $service->id,
                        $service->payable_amount,
                        $advancePaid,
                        "Other Service: " . $service->service_name . " - " . $service->name,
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

            return $service;
        });
    }

    public function findForUser(int $id, int $userId): OtherService
    {
        $service = OtherService::findOrFail($id);
        if ($service->created_by !== $userId) {
            abort(403);
        }
        return $service->load('head');
    }

    public function processDeferredCreditLedger(int $bookingId)
    {
        $service = OtherService::find($bookingId);
        if (!$service || $service->payment_method !== 'credit') return;

        $payableAmount = $service->payable_amount;
        $advancePaid = 0; // Credit always has 0 advance paid

        $targetHeadId = $service->head_id;
        $agentId = $service->agent_id;

        if ($service->client_type === 'agent' && !empty($agentId)) {
            $this->accountsService->updateAgentBalance($agentId, (float)$payableAmount);
        }

        if (!empty($targetHeadId)) {
            $this->ledgerService->recordTransaction(
                $targetHeadId,
                'Other',
                $service->id,
                (float)$payableAmount,
                (float)$advancePaid,
                "Other Service: " . $service->service_name . " - " . $service->name,
                'credit'
            );
        }
    }

    /**
     * Internal helper - deprecated
     */
    private function creditDueBalance(array $data, float $dueAmount, int $userId, OtherService $service): void
    {
        // Deprecated
    }

    private function findHead($data, $userId)
    {
        if (!empty($data['head_id'])) {
            return Head::find($data['head_id']);
        }
        $careOfName = $data['care_of'] ?? null;
        if ($careOfName) {
            return Head::where('created_by', $userId)->where('name', $careOfName)->first();
        }
        return null;
    }
}
