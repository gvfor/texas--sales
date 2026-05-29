<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VisaApiService
{
    protected $baseUrl;
    protected $ledgerService;

    public function __construct(HeadLedgerService $ledgerService)
    {
        // Using the internal API URL as configured in services.php
        $this->baseUrl = rtrim(config('services.texas_api.base_url', 'http://127.0.0.1:8000/api'), '/');
        $this->ledgerService = $ledgerService;
    }

    /**
     * Fetch active visa countries.
     *
     * @return array
     */
    public function getCountries()
    {
        try {
            $response = Http::get("{$this->baseUrl}/visa-countries");

            if ($response->successful()) {
                return $response->json('data', []);
            }
            
            Log::error('Failed to fetch visa countries: ' . $response->body());
            return [];
        } catch (\Exception $e) {
            Log::error('Exception fetching visa countries: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Fetch visa packs for a specific country.
     *
     * @param int $countryId
     * @return array
     */
    public function getVisaPacks($countryId)
    {
        try {
            $response = Http::get("{$this->baseUrl}/visa-packs/{$countryId}");

            if ($response->successful()) {
                return $response->json('data', []);
            }

            Log::error("Failed to fetch visa packs for country {$countryId}: " . $response->body());
            return [];
        } catch (\Exception $e) {
            Log::error("Exception fetching visa packs for country {$countryId}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Submit a new visa application (Save Locally).
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function createApplication(array $data, array $files = [])
    {
        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            // Resolve the visa pack name from external API and store it locally
            $visaPackName = null;
            try {
                $packs = $this->getVisaPacks($data['country_id']);
                $pack = collect($packs)->firstWhere('id', $data['visa_pack_id']);
                $visaPackName = $pack['title'] ?? ($pack['visa_type']['title'] ?? null);
            } catch (\Exception $e) {
                // Non-fatal — pack name will be null
            }

            $paymentMethod = $data['payment_method'] ?? 'cash';
            
            $payableAmount = (float)($data['payable_amount'] ?? $data['amount'] ?? 0);
            // If payment method is wallet, cash, or online, we settle the full amount immediately.
            $advancePaid = in_array($paymentMethod, ['wallet', 'cash', 'online']) ? $payableAmount : 0;

            $agentId = $data['agent_id'] ?? null;
            if (($data['client_type'] ?? 'customer') === 'agent' && empty($agentId) && !empty($data['agent'])) {
                $agent = app(\App\Services\AccountsApiService::class)->getAgentByName($data['agent']);
                $agentId = $agent['id'] ?? null;
            }

            $application = \App\Models\SalesVisaApplication::create([
                'country_id'        => $data['country_id'],
                'visa_pack_id'      => $data['visa_pack_id'],
                'visa_pack_name'    => $visaPackName,
                'user_id'           => auth()->id(),
                'head_id'           => $data['head_id'] ?? null,
                'agent'             => $data['agent'] ?? null,
                'agent_id'          => $agentId,
                'payment_status'    => ($paymentMethod === 'wallet') ? 'success' : 'pending',
                'processing_status' => 'pending',
                'client_type'       => $data['client_type'] ?? 'customer',
                'payable_amount'    => $payableAmount,
                'advance_paid_amount'=> $advancePaid,
                'balance_amount'    => $payableAmount - $advancePaid,
                'bank_id'           => $data['bank_id'] ?? null,
                'bank_name'         => $data['bank_name'] ?? null,
            ]);

            // Create Data for Applicant
            $isInHouse = isset($data['is_inhouse']) && $data['is_inhouse'] == '1';
            $expectedSupplierCost = $isInHouse ? 0 : ($data['expected_supplier_cost'] ?? 0);
            $supplierId = $isInHouse ? null : ($data['supplier_id'] ?? null);
            $supplierName = $isInHouse ? null : app(\App\Services\AccountsApiService::class)->getSupplierName($supplierId, 'visa_application');
            $profit = $isInHouse ? 0 : ($payableAmount - $expectedSupplierCost);

            $applicantData = [
                'sales_visa_application_id' => $application->id,
                'head_id' => $data['head_id'] ?? null,
                'prefix' => $data['prefix'] ?? null,
                'f_name' => $data['f_name'],
                'l_name' => $data['l_name'],
                'dob' => $data['dob'] ?? null,
                'nationality' => $data['nationality'],
                'care_of' => $data['care_of'] ?? null,
                'contact_no' => $data['contact_no'],
                'email_id' => $data['email_id'],
                'passport_no' => $data['passport_no'],
                'iqama_hotel_no' => $data['iqama_hotel_no'] ?? null,
                'payable_amount' => $payableAmount,
                'advance_paid_amount' => $advancePaid,
                'balance_amount' => $payableAmount - $advancePaid,
                'is_inhouse' => $isInHouse,
                'supplier_id' => $supplierId,
                'supplier_name' => $supplierName,
                'expected_supplier_cost' => $expectedSupplierCost,
                'profit' => $profit,
                'payment_method' => $paymentMethod,
                'payment_status' => ($paymentMethod === 'wallet') ? 'success' : 'pending',
                'processed_by' => $data['processed_by'] ?? null,
                'bank_id' => $data['bank_id'] ?? null,
                'bank_name' => $data['bank_name'] ?? null,
            ];

            // Handle Files (Upload and get paths)
            if (isset($files['bank_doc'])) {
                $path = $files['bank_doc']->store('visa-docs/bank', 'public');
                $applicantData['bank_doc'] = $path;
            }
            
            if (isset($files['passport_front'])) {
                $path = $files['passport_front']->store('visa-docs/passport', 'public');
                $applicantData['passport_front'] = $path;
            }

            if (isset($files['passport_back'])) {
                $path = $files['passport_back']->store('visa-docs/passport', 'public');
                $applicantData['passport_back'] = $path;
            }

            if (isset($files['payment_proof'])) {
                $path = $files['payment_proof']->store('visa-docs/payment', 'public');
                $applicantData['payment_proof'] = $path;
            }

            if (isset($files['iqama_hotel_no'])) {
                $path = $files['iqama_hotel_no']->store('visa-docs/iqama', 'public');
                $applicantData['iqama_hotel_no'] = $path;
            }

            // Create Applicant Record
            $applicant = \App\Models\SalesVisaApplicant::create($applicantData);

            // 4. Handle Ledger recording (Debit: Full Amount, Credit: Advance Paid)
            $targetHeadId = $data['head_id'] ?? null;
            
            // If it's an agent, try to resolve their synced Head record
            if (($data['client_type'] ?? 'customer') === 'agent' && !empty($agentId)) {
                $agentCode = 'AGT-' . str_pad($agentId, 3, '0', STR_PAD_LEFT);
                $agentHead = \App\Models\Head::where('user_id', $agentCode)->first();
                if ($agentHead) {
                    $targetHeadId = $agentHead->id;
                    $applicant->head_id = $targetHeadId;
                    $applicant->save();
                }
                
                if ($paymentMethod !== 'credit') {
                    // Still update external agent balance
                    app(\App\Services\AccountsApiService::class)->updateAgentBalance($agentId, $payableAmount - $advancePaid);

                    // Sync wallet deduction to external portal if paid via wallet
                    if ($paymentMethod === 'wallet') {
                        app(\App\Services\AccountsApiService::class)->updateAgentWallet($agentId, -$payableAmount);
                        \Illuminate\Support\Facades\Log::info("Visa Application: Synced external wallet deduction for Agent {$agentId}");
                    }
                }
            }

            if (!empty($targetHeadId)) {
                if ($paymentMethod !== 'credit') {
                    $this->ledgerService->recordTransaction(
                        $targetHeadId,
                        'Visa',
                        $applicant->id,
                        $payableAmount,
                        $advancePaid,
                        "Visa Application: " . ($applicant->application->visa_pack_name ?? 'Visa') . " - " . $applicant->f_name . " " . $applicant->l_name,
                        $paymentMethod
                    );
                }
            }
            
            \Illuminate\Support\Facades\DB::commit();

            return [
                'success' => true,
                'data' => $application,
                'message' => 'Application submitted successfully.'
            ];

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Exception submitting visa application: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'System error: ' . $e->getMessage()
            ];
        }
    }

    public function updateStatus(\App\Models\SalesVisaApplication $application, int $userId, array $validated)
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($application, $userId, $validated) {
            $application->update([
                'status' => $validated['status'],
                'remarks' => $validated['remarks'] ?? $application->remarks,
            ]);

            return $application;
        });
    }

    public function processDeferredCreditLedger(int $bookingId)
    {
        $applicant = \App\Models\SalesVisaApplicant::with('application')->find($bookingId);
        if (!$applicant || $applicant->payment_method !== 'credit') return;

        $payableAmount = $applicant->payable_amount;
        $advancePaid = 0; // Credit always has 0 advance paid

        $targetHeadId = $applicant->head_id;
        $agentId = $applicant->agent_id;

        if (($applicant->application->client_type ?? 'customer') === 'agent' && !empty($agentId)) {
            app(\App\Services\AccountsApiService::class)->updateAgentBalance($agentId, (float)$payableAmount);
        }

        if (!empty($targetHeadId)) {
            $this->ledgerService->recordTransaction(
                $targetHeadId,
                'Visa',
                $applicant->id,
                (float)$payableAmount,
                (float)$advancePaid,
                "Visa Application: " . ($applicant->application->visa_pack_name ?? 'Visa') . " - " . $applicant->f_name . " " . $applicant->l_name,
                'credit'
            );
        }
    }
}
