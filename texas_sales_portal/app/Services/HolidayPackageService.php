<?php

namespace App\Services;

use App\Models\Head;
use App\Models\HolidayPackage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class HolidayPackageService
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
            'heads'       => Head::where('created_by', $userId)->where('status', 'active')->where('type', 'customer')->orderBy('first_name')->get(),
            'suppliers'   => $this->accountsService->getSuppliers('holiday_packages'),
            'agents'      => $this->accountsService->getAgents($userId),
            'allCountries'=> config('countries'),
            'banks'       => $this->accountsService->getBanks(),
        ];
    }

    public function listForUser(int $userId, ?string $search, int $perPage = 10)
    {
        return HolidayPackage::with('head')
            ->where('created_by', $userId)
            ->when($search, function ($query, $search) {
                $query->where('booking_id',      'like', "%{$search}%")
                      ->orWhere('passenger_name', 'like', "%{$search}%")
                      ->orWhere('supplier',        'like', "%{$search}%")
                      ->orWhere('country',         'like', "%{$search}%")
                      ->orWhere('agent',            'like', "%{$search}%")
                      ->orWhereHas('head', function ($q) use ($search) {
                          $q->where('name', 'like', "%{$search}%");
                      });
            })
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Create a new Holiday Package record inside a DB transaction.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \Exception
     */
    public function createPackage(int $userId, array $data, ?UploadedFile $paymentProof): HolidayPackage
    {
        return DB::transaction(function () use ($userId, $data, $paymentProof) {

            // 1. IDOR guard
            if (!empty($data['head_id'])) {
                Head::where('id', $data['head_id'])->where('created_by', $userId)->firstOrFail();
            }

            // 2. Supplier context
            $isInHouse            = ($data['is_inhouse'] == '1');
            $supplierId           = $isInHouse ? null : ($data['supplier_id'] ?? null);
            $supplierName         = $isInHouse ? null : $this->accountsService->getSupplierName($supplierId, 'holiday_packages');
            $expectedSupplierCost = $isInHouse ? 0    : ($data['expected_supplier_cost'] ?? 0);
            $paymentMode = $data['payment_mode'];

            $payableAmount = (float)($data['amount'] ?? 0);
            // If payment method is wallet, cash, or online, we settle the full amount immediately.
            $advancePaid = in_array($paymentMode, ['wallet', 'cash', 'online']) ? $payableAmount : 0;

            $profit               = $isInHouse ? 0 : ($payableAmount - $expectedSupplierCost);

            // 3. File upload
            $paymentProofPath = null;
            if ($paymentProof) {
                $filename         = time() . '_' . $paymentProof->getClientOriginalName();
                $paymentProofPath = $paymentProof->storeAs('holiday_payment_proofs', $filename, 'public');
            }

            $agentId = $data['agent_id'] ?? null;
            if ($data['client_type'] === 'agent' && empty($agentId) && !empty($data['agent'])) {
                $agent = $this->accountsService->getAgentByName($data['agent']);
                $agentId = $agent['id'] ?? null;
            }

            // 4. Persist
            $package = HolidayPackage::create([
                'created_by'            => $userId,
                'client_type'           => $data['client_type'],
                'head_id'               => $data['head_id'] ?? null,
                'agent'                 => $data['agent'] ?? null,
                'agent_id'              => $agentId,
                'prefix'                => $data['prefix'],
                'passenger_name'        => $data['passenger_name'],
                'is_inhouse'            => $isInHouse,
                'supplier_id'           => $supplierId,
                'supplier_name'         => $supplierName,
                'expected_supplier_cost'=> $expectedSupplierCost,
                'country'               => $data['country'],
                'days'                  => $data['days'],
                'payable_amount'        => $payableAmount,
                'advance_paid_amount'   => $advancePaid,
                'balance_amount'        => $payableAmount - $advancePaid,
                'profit'                => $profit,
                'payment_mode'          => $paymentMode,
                'bank_id'               => $paymentMode === 'online' ? ($data['bank_id'] ?? null) : null,
                'bank_name'             => $paymentMode === 'online' ? ($data['bank_name'] ?? null) : null,
                'payment_proof'         => $paymentProofPath,
                'payment_status'        => ($paymentMode === 'wallet') ? 'success' : 'pending',
            ]);

            // 5. Handle Wallet and Balance (Ledger)
            $targetHeadId = $package->head_id;

            if ($package->client_type === 'agent' && !empty($agentId)) {
                $agentCode = 'AGT-' . str_pad($agentId, 3, '0', STR_PAD_LEFT);
                $agentHead = \App\Models\Head::where('user_id', $agentCode)->first();
                if ($agentHead) {
                    $targetHeadId = $agentHead->id;
                    $package->head_id = $targetHeadId;
                    $package->save();
                }

                if ($paymentMode !== 'credit') {
                    // Still update external agent balance
                    $this->accountsService->updateAgentBalance($agentId, $package->payable_amount - $advancePaid);

                    // Sync wallet deduction to external portal if paid via wallet
                    if ($paymentMode === 'wallet') {
                        $this->accountsService->updateAgentWallet($agentId, -$package->payable_amount);
                        Log::info("Holiday Package: Synced external wallet deduction for Agent {$agentId}");
                    }
                }
            }

            if (!empty($targetHeadId)) {
                if ($paymentMode !== 'credit') {
                    $this->ledgerService->recordTransaction(
                        $targetHeadId,
                        'Holiday',
                        $package->id,
                        $package->payable_amount,
                        $advancePaid,
                        "Holiday Package: " . $package->country . " - " . $package->passenger_name,
                        $paymentMode
                    );
                }
            }



            // 6. Salesman profit (external only)
            if (!$isInHouse && $profit > 0) {
                $user = User::find($userId);
                if ($user) {
                    $user->addProfit($profit);
                }
            }

            return $package;
        });
    }

    public function findForUser(int $id, int $userId): HolidayPackage
    {
        $package = HolidayPackage::with('head')->findOrFail($id);
        if ($package->created_by !== $userId) {
            abort(403);
        }
        return $package->load('head');
    }

    public function processDeferredCreditLedger(int $bookingId)
    {
        $package = HolidayPackage::find($bookingId);
        if (!$package || $package->payment_mode !== 'credit') return;

        $payableAmount = $package->payable_amount;
        $advancePaid = 0; // Credit always has 0 advance paid

        $targetHeadId = $package->head_id;
        $agentId = $package->agent_id;

        if ($package->client_type === 'agent' && !empty($agentId)) {
            $this->accountsService->updateAgentBalance($agentId, (float)$payableAmount);
        }

        if (!empty($targetHeadId)) {
            $this->ledgerService->recordTransaction(
                $targetHeadId,
                'Holiday',
                $package->id,
                (float)$payableAmount,
                (float)$advancePaid,
                "Holiday Package: " . $package->country . " - " . $package->passenger_name,
                'credit'
            );
        }
    }

    /**
     * Internal helper - deprecated
     */
    private function creditDueBalance(array $data, float $dueAmount, int $userId, HolidayPackage $package): void
    {
        // Deprecated
    }
}
