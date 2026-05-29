<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OtherServiceApiQueryService;
use Illuminate\Http\Request;

class OtherServiceApiController extends Controller
{
    protected $service;

    public function __construct(OtherServiceApiQueryService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        return response()->json(['status' => 'success', 'data' => $this->service->list($request->only('user_id', 'status', 'ids'))]);
    }

    public function show($id)
    {
        $service = $this->service->find($id);

        if (!$service) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $service]);
    }


    public function updatePaymentStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string|in:pending,success,failed,cancelled,collection,collected,paid',
            'cost'   => 'nullable|numeric',
        ]);

        $service = $this->service->updatePaymentStatus(
            $id,
            $request->status,
            $request->payment_reference,
            $request->has('cost') ? (float) $request->cost : null
        );

        if (!$service) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'message' => 'Payment status updated successfully', 'data' => $service]);
    }

    public function getPending(Request $request)
    {
        return response()->json(['status' => 'success', 'data' => $this->service->listPending($request->only('user_id'))]);
    }
}
