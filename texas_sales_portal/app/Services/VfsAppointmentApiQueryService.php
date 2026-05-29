<?php

namespace App\Services;

use App\Models\VfsAppointment;

class VfsAppointmentApiQueryService
{
    public function list(array $filters, int $perPage = 20)
    {
        $query = VfsAppointment::with(['head', 'creator', 'govtFees'])->select('*')->latest();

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
        return VfsAppointment::with(['head', 'creator', 'govtFees'])->find($id);
    }

    public function listPending(array $filters, int $perPage = 20)
    {
        $query = VfsAppointment::with(['head', 'creator', 'govtFees'])->select('*')
            ->where('processing_status', 'pending')->latest();

        if (!empty($filters['user_id'])) {
            $query->where('created_by', $filters['user_id']);
        }

        return $query->paginate($perPage);
    }

    /**
     * @return VfsAppointment|null
     */
    public function updateProcessingStatus(int $id, array $data)
    {
        $appointment = VfsAppointment::find($id);
        if (!$appointment) {
            return null;
        }

        $appointment->update($data);

        if ($appointment->creator) {
            $appointment->creator->notify(new \App\Notifications\ServiceStatusUpdated(
                'VFS Appointment Update',
                "VFS Appointment #{$appointment->id} processing status updated to " . ucfirst($data['processing_status']) . ".",
                "/vfs-appointments/{$appointment->id}"
            ));
        }

        return $appointment;
    }
    

    /**
     * @return VfsAppointment|null
     */
    public function updatePaymentStatus(int $id, string $status, ?string $paymentReference, ?float $cost)
    {
        $appointment = VfsAppointment::with('creator')->find($id);
        if (!$appointment) {
            return null;
        }

        $oldStatus = $appointment->payment_status;

        $data = [
            'payment_status'    => $status,
            'payment_reference' => $paymentReference,
        ];

        // Profit calculation: skip if in-house as InHouseCostSyncController handles it.
        if ($status === 'paid' && $cost !== null && $cost > 0 && !$appointment->is_inhouse) {
            $profit                = $appointment->payable_amount - $cost;
            $data['expected_supplier_cost'] = $cost;
            $data['profit']        = $profit;

            if ($appointment->creator) {
                $appointment->creator->addProfit($profit);
            }
        }

        $appointment->update($data);

        // Defer credit ledger recording until accountant approves
        if ($appointment->payment_mode === 'credit' && !in_array($oldStatus, ['success', 'paid']) && in_array($status, ['success', 'paid'])) {
            app(\App\Services\VfsAppointmentService::class)->processDeferredCreditLedger($appointment->id);
        }

        if ($appointment->creator) {
            $appointment->creator->notify(new \App\Notifications\ServiceStatusUpdated(
                'VFS Appointment Payment Update',
                "VFS Appointment #{$appointment->id} payment status updated to " . ucfirst($status) . ". Check Accounts Portal for details.",
                "/vfs-appointments/{$appointment->id}"
            ));
        }

        return $appointment;
    }

    /**
     * Update VFS Appointment details (Date and Time)
     * @return VfsAppointment|null
     */
    public function update(int $id, array $data)
    {
        $appointment = VfsAppointment::find($id);
        if (!$appointment) {
            return null;
        }

        $appointment->update($data);

        return $appointment;
    }

    /**
     * Start processing VFS Appointment
     * @return VfsAppointment|null
     */
    public function process(int $id, string $vfsAppId, array $govtFees = [])
    {
        $appointment = VfsAppointment::find($id);
        if (!$appointment) {
            return null;
        }

        $appointment->update([
            'processing_status' => 'Under Review',
            'vfs_app_id'        => $vfsAppId
        ]);

        if (!empty($govtFees)) {
            $appointment->govtFees()->delete();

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

                $appointment->govtFees()->create([
                    'amount' => $feeAmount,
                    'transaction_no' => $feeTxn,
                    'payment_proof' => $feeProofPath,
                    'govt_fee_description' => $feeDesc,
                ]);
            }
        }

        if ($appointment->creator) {
            $appointment->creator->notify(new \App\Notifications\ServiceStatusUpdated(
                'VFS Appointment Processing',
                "VFS Appointment #{$appointment->id} is now Under Review. Ref No: {$vfsAppId}.",
                "/vfs-appointments/{$appointment->id}"
            ));
        }

        return $appointment;
    }

    /**
     * Update VFS Application ID without status change.
     */
    public function updateVfsId(int $id, string $vfsAppId)
    {
        $appointment = VfsAppointment::find($id);
        if (!$appointment) {
            return null;
        }

        $appointment->update([
            'vfs_app_id' => $vfsAppId,
        ]);

        return $appointment;
    }
}
