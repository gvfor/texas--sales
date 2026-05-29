<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\HeadApiService;
use Illuminate\Http\Request;

class HeadApiController extends Controller
{
    protected $service;

    public function __construct(HeadApiService $service)
    {
        $this->service = $service;
    }

    public function index()
    {
        $heads = $this->service->listActive();

        return response()->json([
            'status' => 'success',
            'data'   => $heads,
            'count'  => $heads->count(),
        ]);
    }

    public function show($id)
    {
        try {
            $data = $this->service->getHeadDetails((int) $id);
            return response()->json([
                'status' => 'success',
                'data'   => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Head not found',
            ], 404);
        }
    }

    public function summary()
    {
        $heads = $this->service->listHeadsSummary();

        return response()->json([
            'status' => 'success',
            'data'   => $heads,
            'count'  => $heads->count(),
        ]);
    }

    /**
     * Credit a head's wallet (called by Accounts Portal for Sales Returns).
     * POST /api/heads/{id}/credit-wallet
     */
    public function creditWallet(Request $request, $id)
    {
        $request->validate([
            'amount'       => 'required|numeric|min:0.001',
            'description'  => 'nullable|string|max:500',
            'service_type' => 'nullable|string',
            'service_id'   => 'nullable|integer',
        ]);

        try {
            $head = $this->service->creditWallet(
                (int) $id,
                (float) $request->amount,
                $request->description ?? 'Sales Return Refund',
                $request->service_type,
                $request->service_id
            );

            return response()->json([
                'status'         => 'success',
                'message'        => 'Wallet credited successfully.',
                'head_id'        => $head->id,
                'wallet_balance' => (float) $head->wallet,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Debit a head's wallet (called by Accounts Portal).
     * POST /api/heads/{id}/debit-wallet
     */
    public function debitWallet(Request $request, $id)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.001',
            'reason' => 'required|string|max:500',
        ]);

        try {
            $head = $this->service->debitWallet(
                (int) $id,
                (float) $request->amount,
                $request->reason
            );

            return response()->json([
                'status'         => 'success',
                'message'        => 'Wallet debited successfully.',
                'head_id'        => $head->id,
                'wallet_balance' => (float) $head->wallet,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
