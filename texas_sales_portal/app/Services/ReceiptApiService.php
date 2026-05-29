<?php

namespace App\Services;

use App\Models\Receipt;
use App\Services\BookingPaymentService;
use Illuminate\Support\Facades\Log;

class ReceiptApiService
{
    protected $paymentService;

    public function __construct(BookingPaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Enrich a receipt with salesman_id and salesman_name virtual fields.
     *
     * @param  Receipt $receipt
     * @return Receipt
     */
    public function withSalesman(Receipt $receipt): Receipt
    {
        $receipt->salesman_id   = $receipt->created_by;
        $salesman               = $receipt->salesman;
        $receipt->salesman_name = $salesman ? $salesman->name : null;
        return $receipt;
    }

    /**
     * Build and paginate a receipt query using the given filters.
     *
     * @param  array $filters  Keys: user_id, status, payment_mode, service, head_id, ids
     * @param  int   $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function listReceipts(array $filters, int $perPage = 20)
    {
        $query = Receipt::with(['head', 'salesman'])->select('*')->latest();

        if (!empty($filters['user_id'])) {
            $query->where('created_by', $filters['user_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['payment_mode'])) {
            $query->where('payment_mode', $filters['payment_mode']);
        }
        if (!empty($filters['service'])) {
            $query->where('service', $filters['service']);
        }
        if (!empty($filters['head_id'])) {
            $query->where('head_id', $filters['head_id']);
        }
        if (!empty($filters['ids'])) {
            $ids = explode(',', $filters['ids']);
            $query->whereIn('id', $ids);
        }

        $receipts = $query->paginate($perPage);

        $self = $this;
        $receipts->getCollection()->transform(function ($r) use ($self) {
            return $self->withSalesman($r);
        });

        return $receipts;
    }

    /**
     * Get paginated pending receipts, optionally filtered by user_id and service.
     */
    public function listPending(array $filters, int $perPage = 20)
    {
        $query = Receipt::with(['head', 'salesman'])->where('status', 'pending')->latest();

        if (!empty($filters['user_id'])) {
            $query->where('created_by', $filters['user_id']);
        }
        if (!empty($filters['service'])) {
            $query->where('service', $filters['service']);
        }

        $receipts = $query->paginate($perPage);

        $self = $this;
        $receipts->getCollection()->transform(function ($r) use ($self) {
            return $self->withSalesman($r);
        });

        return $receipts;
    }

    /**
     * Find a single receipt by primary key.
     *
     * @return Receipt|null
     */
    public function findById(int $id)
    {
        $receipt = Receipt::with(['head', 'salesman'])->find($id);
        return $receipt ? $this->withSalesman($receipt) : null;
    }

    /**
     * Find a receipt by its INV string (e.g. INV1849).
     *
     * @return Receipt|null
     */
    public function findByReceiptId(string $receiptId)
    {
        $receipt = Receipt::with(['head', 'salesman'])->where('receipt_id', $receiptId)->first();
        return $receipt ? $this->withSalesman($receipt) : null;
    }

    /**
     * Update the status of a receipt.
     * When transitioning to 'success', allocate funds to the booking and record
     * the payment_reference coming from the Accounts Portal.
     *
     * @return Receipt
     */
    public function updateStatus(int $id, string $status, ?string $paymentReference = null): Receipt
    {
        /** @var Receipt $receipt */
        $receipt = Receipt::findOrFail($id);
        $wasNotSuccess = $receipt->status !== 'success';

        $updateData = ['status' => $status];
        if ($paymentReference) {
            $updateData['payment_reference'] = $paymentReference;
        }

        $receipt->update($updateData);

        // Trigger allocation or wallet credit only when first transitioning to 'success'
        if ($status === 'success' && $wasNotSuccess) {
            try {
                $freshReceipt = $receipt->fresh();
                $this->paymentService->allocateReceipt($freshReceipt);
                Log::info("Receipt {$freshReceipt->receipt_id} verified by accountant: funds allocated / wallet credited.");
            } catch (\Exception $e) {
                Log::error("Receipt {$receipt->receipt_id}: allocation failed after verification: " . $e->getMessage());
                // Don't re-throw — status is saved. Log and continue.
            }
        } elseif ($status === 'success' && !$wasNotSuccess) {
            Log::info("Receipt {$receipt->receipt_id} already success. Skipping allocation.");
        }

        $receipt->load(['head', 'salesman']);
        return $this->withSalesman($receipt);
    }
}
