<?php

namespace App\Services;

use App\Models\Head;
use App\Models\User;
use App\Models\VfsAppointment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class VfsAppointmentService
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

    // -------------------------------------------------------------------------
    // Query helpers (used by controller index / create)
    // -------------------------------------------------------------------------

    /**
     * Return a paginated list of VFS appointments owned by the given user,
     * optionally filtered by a search string.
     *
     * @param  int         $userId
     * @param  string|null $search
     * @param  int         $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function listForUser(int $userId, ?string $search, int $perPage = 10)
    {
        return VfsAppointment::with('head')
            ->where('created_by', $userId)
            ->when($search, function ($query, $search) {
                $query->where('vfs_id',   'like', "%{$search}%")
                      ->orWhere('name',      'like', "%{$search}%")
                      ->orWhere('supplier',  'like', "%{$search}%")
                      ->orWhere('country',   'like', "%{$search}%")
                      ->orWhere('agent',     'like', "%{$search}%")
                      ->orWhereHas('head', function ($q) use ($search) {
                          $q->where('name', 'like', "%{$search}%");
                      });
            })
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Fetch all data needed to populate the create form.
     *
     * @param  int $userId
     * @return array{heads: \Illuminate\Support\Collection, suppliers: array, agents: array, banks: array}
     */
    public function getCreateFormData(int $userId): array
    {
        return [
            'heads'     => Head::where('created_by', $userId)
                               ->where('status', 'active')
                               ->where('type', 'customer')
                               ->orderBy('first_name')
                               ->get(),
            'suppliers' => $this->accountsService->getSuppliers('vfs_appointments'),
            'agents'    => $this->accountsService->getAgents($userId),
            'banks'     => $this->accountsService->getBanks(),
        ];
    }

    // -------------------------------------------------------------------------
    // Core business logic
    // -------------------------------------------------------------------------

    /**
     * Create a new VFS appointment and run all associated side-effects:
     *   - Resolve supplier name from accounts service
     *   - Verify head ownership
     *   - Upload payment proof file
     *   - Persist the appointment
     *   - Credit due balance / agent balance
     *   - Record salesman profit
     *
     * All DB writes are wrapped in a single transaction.
     *
     * @param  int               $userId         Authenticated user creating the record
     * @param  array             $data           Validated input data
     * @param  UploadedFile|null $paymentProof   Uploaded file (or null)
     * @return VfsAppointment
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException  If head_id does not belong to user
     * @throws \Exception  On any other failure (transaction rolls back)
     */
    public function createAppointment(int $userId, array $data, ?UploadedFile $paymentProof): VfsAppointment
    {
        return DB::transaction(function () use ($userId, $data, $paymentProof) {

            // 1. Determine supplier context ----------------------------------------
            $paymentMode = $data['payment_mode'];

            $payableAmount = (float)($data['amount'] ?? 0);
            // If payment method is wallet, cash, or online, we settle the full amount immediately.
            $advancePaid = in_array($paymentMode, ['wallet', 'cash', 'online']) ? $payableAmount : 0;

            $isInHouse            = ($data['is_inhouse'] == '1');
            $supplierId           = $isInHouse ? null : ($data['supplier_id'] ?? null);
            $supplierName         = $isInHouse ? null : $this->accountsService->getSupplierName($supplierId, 'vfs_appointments');
            $expectedSupplierCost = $isInHouse ? 0   : ($data['expected_supplier_cost'] ?? 0);
            $profit               = $isInHouse ? 0   : ($payableAmount - $expectedSupplierCost);

            // 2. IDOR guard: verify head belongs to this user ----------------------
            if (!empty($data['head_id'])) {
                Head::where('id', $data['head_id'])
                    ->where('created_by', $userId)
                    ->firstOrFail();
            }

            // 3. Handle file upload ------------------------------------------------
            $paymentProofPath = $this->storePaymentProof($paymentProof);

            $agentId = $data['agent_id'] ?? null;
            if ($data['client_type'] === 'agent' && empty($agentId) && !empty($data['agent'])) {
                $agent = $this->accountsService->getAgentByName($data['agent']);
                $agentId = $agent['id'] ?? null;
            }

            // 4. Persist the appointment ------------------------------------------
            $appointment = VfsAppointment::create([
                'created_by'            => $userId,
                'client_type'           => $data['client_type'],
                'head_id'               => $data['head_id'] ?? null,
                'agent'                 => $data['agent'] ?? null,
                'agent_id'              => $agentId,
                'prefix'                => $data['prefix'],
                'name'                  => $data['name'],
                'is_inhouse'            => $isInHouse,
                'supplier_id'           => $supplierId,
                'supplier_name'         => $supplierName,
                'expected_supplier_cost'=> $expectedSupplierCost,
                'profit'                => $profit,
                'country'               => $data['country'],
                'visa_type'             => $data['visa_type'],
                'appointment_date'      => $data['appointment_date'] ?? null,
                'appointment_time'      => $data['appointment_time'] ?? null,
                'description'           => $data['description'] ?? null,
                'payable_amount'        => $payableAmount,
                'advance_paid_amount'   => $advancePaid,
                'balance_amount'        => $payableAmount - $advancePaid,
                'payment_mode'          => $paymentMode,
                'payment_proof'         => $paymentProofPath,
                'bank_id'               => $data['bank_id'] ?? null,
                'bank_name'             => $data['bank_name'] ?? null,
                'payment_status'        => ($paymentMode === 'wallet') ? 'success' : 'pending',
            ]);

            // 5. Handle Wallet and Balance (Ledger)
            $targetHeadId = $appointment->head_id;

            if ($appointment->client_type === 'agent' && !empty($agentId)) {
                $agentCode = 'AGT-' . str_pad($agentId, 3, '0', STR_PAD_LEFT);
                $agentHead = \App\Models\Head::where('user_id', $agentCode)->first();
                if ($agentHead) {
                    $targetHeadId = $agentHead->id;
                    $appointment->head_id = $targetHeadId;
                    $appointment->save();
                }

                if ($paymentMode !== 'credit') {
                    // Still update external agent balance
                    $this->accountsService->updateAgentBalance($agentId, (float)$appointment->payable_amount - $advancePaid);

                    // Sync wallet deduction to external portal if paid via wallet
                    if ($paymentMode === 'wallet') {
                        $this->accountsService->updateAgentWallet($agentId, -(float)$appointment->payable_amount);
                        Log::info("VFS Appointment: Synced external wallet deduction for Agent {$agentId}");
                    }
                }
            }

            if (!empty($targetHeadId)) {
                if ($paymentMode !== 'credit') {
                    $this->ledgerService->recordTransaction(
                        $targetHeadId,
                        'VFS',
                        $appointment->id,
                        (float)$appointment->payable_amount,
                        $advancePaid,
                        "VFS Appointment: " . $appointment->country . " - " . $appointment->name,
                        $paymentMode
                    );
                }
            }



            // 6. Record salesman profit (external supplier only) ------------------
            if (!$isInHouse && $profit > 0) {
                $user = User::find($userId);
                if ($user) {
                    $user->addProfit($profit);
                }
            }

            return $appointment;
        });
    }

    /**
     * Find a VFS appointment and verify it belongs to the given user.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \Illuminate\Auth\Access\AuthorizationException
     */
    public function findForUser(int $id, int $userId): VfsAppointment
    {
        $appointment = VfsAppointment::with('head')->findOrFail($id);

        if ($appointment->created_by !== $userId) {
            abort(403);
        }

        return $appointment;
    }

    public function processDeferredCreditLedger(int $bookingId)
    {
        $appointment = VfsAppointment::find($bookingId);
        if (!$appointment || $appointment->payment_mode !== 'credit') return;

        $payableAmount = $appointment->payable_amount;
        $advancePaid = 0; // Credit always has 0 advance paid

        $targetHeadId = $appointment->head_id;
        $agentId = $appointment->agent_id;

        if ($appointment->client_type === 'agent' && !empty($agentId)) {
            $this->accountsService->updateAgentBalance($agentId, (float)$payableAmount);
        }

        if (!empty($targetHeadId)) {
            $this->ledgerService->recordTransaction(
                $targetHeadId,
                'VFS',
                $appointment->id,
                (float)$payableAmount,
                (float)$advancePaid,
                "VFS Appointment: " . $appointment->country . " - " . $appointment->name,
                'credit'
            );
        }
    }

    // -------------------------------------------------------------------------
    // Private helpers (not part of the public API surface)
    // -------------------------------------------------------------------------

    /**
     * Resolve the display name of the supplier from the accounts service.
     */
    private function resolveSupplierName(bool $isInHouse, ?int $supplierId): string
    {
        if ($isInHouse || !$supplierId) {
            return 'In-House';
        }

        $suppliers   = $this->accountsService->getSuppliers();
        $supplierObj = collect($suppliers)->firstWhere('id', $supplierId);

        return $supplierObj['code'] ?? $supplierObj['name'] ?? 'Unknown';
    }

    /**
     * Store an uploaded payment-proof file and return its storage path (or null).
     */
    private function storePaymentProof(?UploadedFile $file): ?string
    {
        if (!$file) {
            return null;
        }

        $filename = time() . '_' . $file->getClientOriginalName();

        return $file->storeAs('vfs_payment_proofs', $filename, 'public');
    }

    /**
     * Internal helper - deprecated in favor of direct service call
     */
    private function creditDueBalance(array $data, float $dueAmount, VfsAppointment $appointment): void
    {
        // Deprecated
    }
}
