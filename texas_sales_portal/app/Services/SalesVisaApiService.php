<?php

namespace App\Services;

use App\Models\SalesVisaApplication;
use App\Models\SalesVisaApplicant;
use Illuminate\Http\UploadedFile;

class SalesVisaApiService
{
    /**
     * @var VisaApiService
     */
    protected $visaApiService;

    public function __construct(VisaApiService $visaApiService)
    {
        $this->visaApiService = $visaApiService;
    }

    /**
     * Build a paginated query of applications, optionally filtered (by user_id, ids).
     *
     * @param  array $filters  Keys: user_id, ids (comma-separated string)
     * @param  int   $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function listApplications(array $filters, int $perPage = 20)
    {
        $query = SalesVisaApplication::with(['applicants' => function ($q) {
            $q->with('govtFees');
        }, 'user'])->latest();

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (!empty($filters['ids'])) {
            $ids = explode(',', $filters['ids']);
            $query->whereIn('id', $ids);
        }

        $applications = $query->paginate($perPage);

        $countries = $this->visaApiService->getCountries();
        foreach ($applications as $application) {
            $this->enrichApplication($application, $countries);
        }

        return $applications;
    }

    /**
     * Find a single application by ID and enrich it.
     *
     * @return SalesVisaApplication|null
     */
    public function findApplication(int $id)
    {
        $application = SalesVisaApplication::with(['applicants.govtFees', 'user'])->find($id);
        if (!$application) {
            return null;
        }

        $countries = $this->visaApiService->getCountries();
        $this->enrichApplication($application, $countries);

        return $application;
    }

    /**
     * Get paginated pending applicant payments (for accountant view).
     */
    public function getPendingPayments(int $perPage = 20)
    {
        $pendingPayments = SalesVisaApplicant::with(['application.user', 'govtFees'])
            ->select('*')
            ->where('payment_status', 'pending')
            ->latest()
            ->paginate($perPage);

        $countries = $this->visaApiService->getCountries();
        foreach ($pendingPayments as $applicant) {
            if ($applicant->application) {
                $country = collect($countries)->firstWhere('id', $applicant->application->country_id);
                $applicant->application->country_name = $country ? ($country['country'] ?? 'Unknown') : 'Unknown';

                $packs = $this->visaApiService->getVisaPacks($applicant->application->country_id);
                $pack  = collect($packs)->firstWhere('id', $applicant->application->visa_pack_id);
                $applicant->application->visa_pack_name = $pack
                    ? ($pack['title'] ?? ($pack['visa_type']['title'] ?? 'Unknown'))
                    : 'Unknown';
            }
        }

        return $pendingPayments;
    }

    /**
     * Update the processing_status of an application and notify the user.
     *
     * @return SalesVisaApplication|null
     */
    public function updateProcessingStatus(int $id, string $status, ?string $note = null)
    {
        $application = SalesVisaApplication::find($id);
        if (!$application) {
            return null;
        }

        $application->update(['processing_status' => $status]);

        if ($application->user) {
            $application->user->notify(new \App\Notifications\ServiceStatusUpdated(
                'Visa Application Update',
                "Visa Application #{$application->id} processing status updated to " . ucfirst($status) . ". Check Accounts Portal for details.",
                "/visa-applications/{$application->id}"
            ));
        }

        return $application;
    }

    /**
     * Update the payment_status of an application and notify the user.
     *
     * @return SalesVisaApplication|null
     */
    public function updatePaymentStatus(int $id, string $status)
    {
        $application = SalesVisaApplication::find($id);
        if (!$application) {
            return null;
        }

        $oldStatus = $application->payment_status;

        $application->update(['payment_status' => $status]);

        // We also need to update all applicants' payment_status to match, and run the ledger logic for credit.
        foreach ($application->applicants as $applicant) {
            $applicant->update(['payment_status' => $status]);

            // Defer credit ledger recording until accountant approves
            if ($applicant->payment_method === 'credit' && !in_array($oldStatus, ['success', 'paid']) && in_array($status, ['success', 'paid'])) {
                app(\App\Services\VisaApiService::class)->processDeferredCreditLedger($applicant->id);
            }
        }

        if ($application->user) {
            $application->user->notify(new \App\Notifications\ServiceStatusUpdated(
                'Visa Application Payment Update',
                "Visa Application #{$application->id} payment status updated to " . ucfirst($status) . ". Check Accounts Portal for details.",
                "/visa-applications/{$application->id}"
            ));
        }

        return $application;
    }

    /**
     * Verify payment for an applicant.
     *
     * @return SalesVisaApplicant|null
     */
    public function verifyPayment(int $applicantId, string $status, ?string $paymentReference, int $confirmedBy, ?float $amount = null)
    {
        $applicant = SalesVisaApplicant::find($applicantId);
        if (!$applicant) {
            return null;
        }

        $updateData = [
            'payment_status'       => $status,
            'payment_reference'    => $paymentReference,
            'payment_confirmed_by' => $confirmedBy,
        ];

        // If payment is successfully verified, reconcile the balance
        if (in_array($status, ['success', 'paid'])) {
            if ($amount !== null && $amount > 0) {
                // Collect flow: NEW cash is being received. Add it to advance_paid_amount.
                // This is used when collecting the remaining balance AFTER the advance was confirmed.
                $currentPaid = (float)($applicant->advance_paid_amount ?? 0);
                $newPaid = $currentPaid + $amount;
                // Clamp to payable_amount to prevent rounding or double-collection issues
                $newPaid = min($newPaid, (float)$applicant->payable_amount);
                $newBalance = max(0, (float)$applicant->payable_amount - $newPaid);

                $updateData['advance_paid_amount'] = $newPaid;
                $updateData['balance_amount'] = $newBalance;
            }
            // If no amount provided: this is a pure "Verify" action — the advance_paid_amount
            // was already recorded in the DB when the applicant was created. We only change status.
            // No amount fields are touched.
        }

        $oldStatus = $applicant->payment_status;
        $applicant->update($updateData);

        // Defer credit ledger recording until accountant approves
        if ($applicant->payment_method === 'credit' && !in_array($oldStatus, ['success', 'paid']) && in_array($status, ['success', 'paid'])) {
            app(\App\Services\VisaApiService::class)->processDeferredCreditLedger($applicant->id);
        }

        if ($applicant->application && $applicant->application->user) {
            $statusMsg = "Visa Applicant #{$applicant->id} payment verified. Status: " . ucfirst($status) . ". Check Accounts Portal for details.";
            $applicant->application->user->notify(new \App\Notifications\ServiceStatusUpdated(
                'Visa Payment Verified',
                $statusMsg,
                "/visa-applications/{$applicant->sales_visa_application_id}"
            ));
        }

        return $applicant;
    }

    /**
     * Assign a visa_app_id to an applicant (marking as processing).
     *
     * @return SalesVisaApplicant|null
     */
    public function updateVisaAppId(int $applicantId, string $visaAppId, int $processedBy, ?float $govtFeeAmount = null, ?string $govtFeeTransactionNo = null, ?UploadedFile $govtFeePaymentProof = null, array $govtFees = [])
    {
        $applicant = SalesVisaApplicant::find($applicantId);
        if (!$applicant) {
            return null;
        }

        $updateData = [
            'visa_app_id'  => $visaAppId,
            'processed_by' => $processedBy,
        ];

        // For backwards compatibility and migration, if legacy fields are provided
        if (empty($govtFees) && ($govtFeeAmount !== null || $govtFeeTransactionNo !== null || $govtFeePaymentProof !== null)) {
            $govtFees = [
                [
                    'amount' => $govtFeeAmount,
                    'transaction_no' => $govtFeeTransactionNo,
                    'payment_proof' => $govtFeePaymentProof
                ]
            ];
        }

        // Keep legacy fields populated on the parent table for compatibility/fallback
        if ($govtFeeAmount !== null) $updateData['govt_fee_amount'] = $govtFeeAmount;
        if ($govtFeeTransactionNo !== null) $updateData['govt_fee_transaction_no'] = $govtFeeTransactionNo;

        if ($govtFeePaymentProof) {
            $updateData['govt_fee_payment_proof'] = $govtFeePaymentProof->store('govt_fee_proofs', 'public');
        }

        $applicant->update($updateData);

        // Process multiple govt fee records
        if (!empty($govtFees)) {
            // Delete existing records to replace them
            $applicant->govtFees()->delete();

            foreach ($govtFees as $fee) {
                $feeAmount = isset($fee['amount']) ? (float)$fee['amount'] : 0.000;
                $feeTxn = $fee['transaction_no'] ?? null;
                $feeDesc = $fee['govt_fee_description'] ?? null;
                $feeProofPath = null;

                if (isset($fee['payment_proof'])) {
                    if ($fee['payment_proof'] instanceof UploadedFile) {
                        $feeProofPath = $fee['payment_proof']->store('govt_fee_proofs', 'public');
                    } elseif (is_string($fee['payment_proof'])) {
                        $feeProofPath = $fee['payment_proof'];
                    }
                } elseif (isset($fee['existing_payment_proof'])) {
                    $feeProofPath = $fee['existing_payment_proof'];
                }

                $applicant->govtFees()->create([
                    'amount' => $feeAmount,
                    'transaction_no' => $feeTxn,
                    'payment_proof' => $feeProofPath,
                    'govt_fee_description' => $feeDesc,
                ]);
            }
        }

        if ($applicant->application) {
            $applicant->application->update(['processing_status' => 'Under Review']);

            if ($applicant->application->user) {
                $statusMsg = "Visa Application #{$applicant->application->id} is now processing (ID updated). Check Accounts Portal for details.";
                $applicant->application->user->notify(new \App\Notifications\ServiceStatusUpdated(
                    'Visa Application Processing',
                    $statusMsg,
                    "/visa-applications/{$applicant->application->id}"
                ));
            }
        }

        // Send email to accountants
        try {
            $accountantEmails = \Illuminate\Support\Facades\DB::table('texasconnect_accounts.users')
                ->whereIn('user_type', ['Accounts', 'master_accountant'])
                ->pluck('email')
                ->toArray();

            if (!empty($accountantEmails)) {
                \Illuminate\Support\Facades\Mail::to($accountantEmails)->send(
                    new \App\Mail\GovPaymentNotificationMail($applicant, $applicant->application)
                );
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to send government payment notification email: ' . $e->getMessage());
        }

        return $applicant;
    }

    /**
     * Edit visa_app_id without changing application status (for Master Accountant).
     *
     * @return SalesVisaApplicant|null
     */
    public function editVisaAppId(int $applicantId, string $visaAppId)
    {
        $applicant = SalesVisaApplicant::find($applicantId);
        if (!$applicant) {
            return null;
        }

        $applicant->update([
            'visa_app_id'  => $visaAppId,
        ]);

        return $applicant;
    }

    /**
     * Approve an application: store document, update status, notify user.
     *
     * @return SalesVisaApplication|null
     */
    public function approveApplication(int $id, UploadedFile $document, ?string $note, int $processedBy)
    {
        $application = SalesVisaApplication::find($id);
        if (!$application) {
            return null;
        }

        $path = $document->store('visa_documents', 'public');

        $application->update([
            'processing_status' => 'approved',
            'visa_document'     => $path,
            'approval_note'     => $note,
        ]);

        if ($application->user) {
            $application->user->notify(new \App\Notifications\ServiceStatusUpdated(
                'Visa Application Approved',
                "Visa Application #{$application->id} has been Approved. Check Accounts Portal for details.",
                "/visa-applications/{$application->id}"
            ));
        }

        return $application;
    }

    /**
     * Reject an application: store document, update status, notify user.
     *
     * @return SalesVisaApplication|null
     */
    public function rejectApplication(int $id, UploadedFile $document, string $note, ?string $refundNote, int $processedBy)
    {
        $application = SalesVisaApplication::find($id);
        if (!$application) {
            return null;
        }

        $path = $document->store('rejection_documents', 'public');

        $application->update([
            'processing_status' => 'rejected',
            'rejection_document'=> $path,
            'rejection_note'    => $note,
            'refund_note'       => $refundNote,
        ]);

        if ($application->user) {
            $application->user->notify(new \App\Notifications\ServiceStatusUpdated(
                'Visa Application Rejected',
                "Visa Application #{$application->id} has been Rejected. Check Accounts Portal for details.",
                "/visa-applications/{$application->id}"
            ));
        }

        return $application;
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Enrich a SalesVisaApplication model with country_name and visa_pack_name.
     *
     * @param  SalesVisaApplication $application
     * @param  array                $countries
     */
    private function enrichApplication(SalesVisaApplication $application, array $countries): void
    {
        $country = collect($countries)->firstWhere('id', $application->country_id);
        $application->country_name = $country ? ($country['country'] ?? 'Unknown') : 'Unknown';

        if (empty($application->visa_pack_name)) {
            $packs = $this->visaApiService->getVisaPacks($application->country_id);
            $pack  = collect($packs)->firstWhere('id', $application->visa_pack_id);
            $application->visa_pack_name = $pack
                ? ($pack['title'] ?? ($pack['visa_type']['title'] ?? 'Unknown'))
                : 'Unknown';
        }
    }
}
