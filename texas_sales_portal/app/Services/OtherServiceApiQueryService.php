<?php

namespace App\Services;

use App\Models\OtherService;

class OtherServiceApiQueryService
{
    public function list(array $filters, int $perPage = 20)
    {
        $query = OtherService::with(['creator'])->select('*')->latest();

        if (!empty($filters['user_id'])) {
            $query->where('created_by', $filters['user_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('payment_status', $filters['status']);
        }
        if (!empty($filters['ids'])) {
            $query->whereIn('id', explode(',', $filters['ids']));
        }

        return $query->paginate($perPage);
    }

    public function find(int $id)
    {
        return OtherService::with(['creator'])->find($id);
    }

    public function listPending(array $filters, int $perPage = 20)
    {
        $query = OtherService::with(['creator'])->select('*')
            ->where('payment_status', 'pending')->latest();

        if (!empty($filters['user_id'])) {
            $query->where('created_by', $filters['user_id']);
        }

        return $query->paginate($perPage);
    }


    /**
     * @return OtherService|null
     */
    public function updatePaymentStatus(int $id, string $status, ?string $paymentReference, ?float $cost)
    {
        $service = OtherService::find($id);
        if (!$service) {
            return null;
        }

        $oldStatus = $service->payment_status;

        $data = [
            'payment_status'    => $status,
            'payment_reference' => $paymentReference,
        ];

        // Profit calculation: skip if in-house as InHouseCostSyncController handles it.
        if (in_array($status, ['success', 'collected']) && $cost !== null && $cost > 0 && !$service->is_inhouse) {
            $profit                = $service->payable_amount - $cost;
            $data['expected_supplier_cost'] = $cost;
            $data['profit']        = $profit;

            if ($service->creator) {
                $service->creator->addProfit($profit);
            }
        }

        $service->update($data);

        // Defer credit ledger recording until accountant approves
        if ($service->payment_method === 'credit' && !in_array($oldStatus, ['success', 'paid']) && in_array($status, ['success', 'paid'])) {
            app(\App\Services\OtherServiceBookingService::class)->processDeferredCreditLedger($service->id);
        }

        if ($service->creator) {
            $service->creator->notify(new \App\Notifications\ServiceStatusUpdated(
                'Other Service Payment Update',
                "Other Service #{$service->id} payment status updated to " . ucfirst($status) . ". Check Accounts Portal for details.",
                "/other-services/{$service->id}"
            ));
        }

        return $service;
    }
}
