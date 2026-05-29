<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DisputeApiService;
use Illuminate\Http\Request;

class DisputeApiController extends Controller
{
    /**
     * @var DisputeApiService
     */
    protected $disputeService;

    public function __construct(DisputeApiService $disputeService)
    {
        $this->disputeService = $disputeService;
    }

    public function index(Request $request)
    {
        $perPage  = $request->input('per_page', 20);
        $disputes = $this->disputeService->listDisputes(
            $request->only('status', 'search'),
            $perPage
        );

        return response()->json(['data' => $disputes]);
    }

    public function show($id)
    {
        $dispute = $this->disputeService->findDispute($id);

        return response()->json([
            'data' => $this->disputeService->formatDispute($dispute, true),
        ]);
    }

    public function resolve(Request $request, $id)
    {
        $request->validate([
            'action'                 => 'required|in:accepted,rejected',
            'resolution'             => 'nullable|string|max:2000',
            'resolved_by'            => 'nullable|string|max:255',
            'approved_refund_amount' => 'nullable|numeric|min:0',
        ]);

        $dispute = $this->disputeService->resolveDispute(
            $id,
            $request->action,
            $request->resolution,
            $request->resolved_by,
            $request->filled('approved_refund_amount') ? (float)$request->approved_refund_amount : null
        );

        return response()->json([
            'success' => true,
            'message' => 'Dispute ' . $request->action . ' successfully.',
            'data'    => $this->disputeService->formatDispute($dispute),
        ]);
    }
}
