<?php

namespace App\Services;

use App\Models\HolidayPackage;

class HolidayPackageApiQueryService
{
    public function list(array $filters, int $perPage = 20)
    {
        $query = HolidayPackage::with(['head', 'creator'])->select('*')->latest();

        if (!empty($filters['user_id'])) {
            $query->where('created_by', $filters['user_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('processing_status', $filters['status']);
        }
        if (!empty($filters['ids'])) {
            $query->whereIn('id', explode(',', $filters['ids']));
        }

        return $query->paginate($perPage);
    }

    public function find(int $id)
    {
        return HolidayPackage::with(['head', 'creator', 'govtFees'])->find($id);
    }

    public function listPending(array $filters, int $perPage = 20)
    {
        $query = HolidayPackage::with(['head', 'creator'])->select('*')
            ->where('processing_status', 'pending')->latest();

        if (!empty($filters['user_id'])) {
            $query->where('created_by', $filters['user_id']);
        }

        return $query->paginate($perPage);
    }

    /**
     * @return HolidayPackage|null
     */
    public function updateProcessingStatus(int $id, string $status)
    {
        $package = HolidayPackage::find($id);
        if (!$package) {
            return null;
        }

        $package->update(['processing_status' => $status]);

        if ($package->creator) {
            $package->creator->notify(new \App\Notifications\ServiceStatusUpdated(
                'Holiday Package Update',
                "Holiday Package #{$package->id} processing status updated to " . ucfirst($status) . ".",
                "/holiday-packages/{$package->id}"
            ));
        }

        return $package;
    }

    /**
     * @return HolidayPackage|null
     */
    public function process(int $id, string $holidayAppId, array $govtFees = [])
    {
        $package = HolidayPackage::find($id);
        if (!$package) {
            return null;
        }

        $package->update([
            'processing_status' => 'under review',
            'holiday_app_id' => $holidayAppId
        ]);

        if (!empty($govtFees)) {
            $package->govtFees()->delete();

            foreach ($govtFees as $fee) {
                $feeAmount = isset($fee['amount']) ? (float)$fee['amount'] : 0.000;
                $feeTxn = $fee['transaction_no'] ?? null;
                $feeDesc = $fee['govt_fee_description'] ?? null;
                $feeProofPath = null;

                if (isset($fee['payment_proof'])) {
                    if ($fee['payment_proof'] instanceof \Illuminate\Http\UploadedFile) {
                        $feeProofPath = $fee['payment_proof']->store('govt_fee_proofs', 'public');
                    } elseif (is_string($fee['payment_proof'])) {
                        $feeProofPath = $fee['payment_proof'];
                    }
                } elseif (isset($fee['existing_payment_proof'])) {
                    $feeProofPath = $fee['existing_payment_proof'];
                }

                $package->govtFees()->create([
                    'amount' => $feeAmount,
                    'transaction_no' => $feeTxn,
                    'payment_proof' => $feeProofPath,
                    'govt_fee_description' => $feeDesc,
                ]);
            }
        }

        if ($package->creator) {
            $package->creator->notify(new \App\Notifications\ServiceStatusUpdated(
                'Holiday Package Processing',
                "Holiday Package #{$package->id} is now Under Review with ID: {$holidayAppId}.",
                "/holiday-packages/{$package->id}"
            ));
        }

        return $package;
    }

    /**
     * Update Holiday Application ID without status change.
     */
    public function updateHolidayId(int $id, string $holidayAppId)
    {
        $package = HolidayPackage::find($id);
        if (!$package) {
            return null;
        }

        $package->update([
            'holiday_app_id' => $holidayAppId,
        ]);

        return $package;
    }

    /**
     * @return HolidayPackage|null
     */
    public function updatePaymentStatus(int $id, string $status, ?string $paymentReference, ?float $cost)
    {
        $package = HolidayPackage::with('creator')->find($id);
        if (!$package) {
            return null;
        }

        $oldStatus = $package->payment_status;

        $data = [
            'payment_status'    => $status,
            'payment_reference' => $paymentReference,
        ];

        // Profit calculation: skip if package is in-house, as InHouseCostSyncController handles that.
        if ($status === 'paid' && $cost !== null && $cost > 0 && !$package->is_inhouse) {
            $profit                = $package->payable_amount - $cost;
            $data['expected_supplier_cost'] = $cost;
            $data['profit']        = $profit;

            if ($package->creator) {
                $package->creator->addProfit($profit);
            }
        }

        $package->update($data);

        // Defer credit ledger recording until accountant approves
        if ($package->payment_mode === 'credit' && !in_array($oldStatus, ['success', 'paid']) && in_array($status, ['success', 'paid'])) {
            app(\App\Services\HolidayPackageService::class)->processDeferredCreditLedger($package->id);
        }

        if ($package->creator) {
            $package->creator->notify(new \App\Notifications\ServiceStatusUpdated(
                'Holiday Package Payment Update',
                "Holiday Package #{$package->id} payment status updated to " . ucfirst($status) . ". Check Accounts Portal for details.",
                "/holiday-packages/{$package->id}"
            ));
        }

        return $package;
    }

    /**
     * Upload multiple documents for a holiday package.
     *
     * @param int $id
     * @param array $documents Array of ['service_name' => string, 'file' => UploadedFile]
     * @return HolidayPackage|null
     */
    public function uploadDocuments(int $id, array $documents)
    {
        $package = HolidayPackage::find($id);
        if (!$package) {
            return null;
        }

        foreach ($documents as $doc) {
            $serviceName = $doc['service_name'];
            $file = $doc['file'];

            if ($file) {
                $path = $file->store('holiday_docs', 'public');
                
                $package->documents()->create([
                    'service_name' => $serviceName,
                    'document_path' => $path
                ]);
            }
        }

        if ($package->creator) {
            $package->creator->notify(new \App\Notifications\ServiceStatusUpdated(
                'Holiday Package Documents',
                "Documents have been uploaded for Holiday Package #{$package->id}.",
                "/holiday-packages/{$package->id}"
            ));
        }

        return $package->fresh(['documents']);
    }
}
