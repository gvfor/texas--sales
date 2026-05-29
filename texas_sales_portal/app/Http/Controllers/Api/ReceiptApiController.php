<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReceiptApiService;
use Illuminate\Http\Request;

class ReceiptApiController extends Controller
{
    /**
     * @var ReceiptApiService
     */
    protected $receiptService;

    public function __construct(ReceiptApiService $receiptService)
    {
        $this->receiptService = $receiptService;
    }

    public function index(Request $request)
    {
        $perPage  = min((int) $request->get('per_page', 20), 500);
        $receipts = $this->receiptService->listReceipts($request->only(
            'user_id', 'status', 'payment_mode', 'service', 'head_id', 'ids'
        ), $perPage);

        return response()->json(['status' => 'success', 'data' => $receipts]);
    }

    public function show($id)
    {
        $receipt = $this->receiptService->findById($id);

        if (!$receipt) {
            return response()->json(['status' => 'error', 'message' => 'Receipt not found'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $receipt]);
    }

    public function findByReceiptId($receiptId)
    {
        $receipt = $this->receiptService->findByReceiptId($receiptId);

        if (!$receipt) {
            return response()->json(['status' => 'error', 'message' => 'Receipt not found'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $receipt]);
    }

    public function getPending(Request $request)
    {
        $perPage  = min((int) $request->get('per_page', 20), 500);
        $receipts = $this->receiptService->listPending($request->only('user_id', 'service'), $perPage);

        return response()->json(['status' => 'success', 'data' => $receipts]);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status'            => 'required|in:pending,collection,collected,success',
            'payment_reference' => 'nullable|string|max:255',
        ]);

        $receipt = $this->receiptService->updateStatus($id, $request->status, $request->payment_reference);

        return response()->json([
            'status'  => 'success',
            'message' => 'Receipt status updated successfully',
            'data'    => $receipt,
        ]);
    }
}
