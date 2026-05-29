<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\HolidayPackageApiQueryService;
use Illuminate\Http\Request;

class HolidayPackageApiController extends Controller
{
    protected $service;

    public function __construct(HolidayPackageApiQueryService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        return response()->json(['status' => 'success', 'data' => $this->service->list($request->only('user_id', 'status', 'ids'))]);
    }

    public function show($id)
    {
        $package = $this->service->find($id);

        if (!$package) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $package]);
    }

    public function updateProcessingStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,completed,cancelled',
        ]);

        $package = $this->service->updateProcessingStatus($id, $request->status);

        if (!$package) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'message' => 'Processing status updated successfully', 'data' => $package]);
    }

    public function process(Request $request, $id)
    {
        $request->validate([
            'holiday_app_id' => 'required|string|max:50',
            'govt_fees' => 'nullable|array',
            'govt_fees.*.amount' => 'nullable|numeric|min:0',
            'govt_fees.*.transaction_no' => 'nullable|string',
            'govt_fees.*.payment_proof' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'govt_fees.*.govt_fee_description' => 'nullable|string|max:255',
        ]);

        $package = $this->service->process($id, $request->holiday_app_id, $request->govt_fees ?? []);

        if (!$package) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'message' => 'Holiday package marked as Under Review', 'data' => $package]);
    }

    public function updateHolidayId(Request $request, $id)
    {
        $request->validate([
            'holiday_app_id' => 'required|string|max:50',
        ]);

        $package = $this->service->updateHolidayId($id, $request->holiday_app_id);

        if (!$package) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'message' => 'Holiday Application ID updated', 'data' => $package]);
    }

    public function updatePaymentStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string|in:pending,success,failed,cancelled,collection,collected,paid',
            'cost'   => 'nullable|numeric',
        ]);

        $package = $this->service->updatePaymentStatus(
            $id,
            $request->status,
            $request->payment_reference,
            $request->has('cost') ? (float) $request->cost : null
        );

        if (!$package) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'message' => 'Payment status updated successfully', 'data' => $package]);
    }

    public function uploadDocuments(Request $request, $id)
    {
        $request->validate([
            'documents' => 'required|array',
            'documents.*.service_name' => 'required|string|max:100',
            'documents.*.file' => 'required|file|max:10240', // 10MB limit
        ]);

        $package = $this->service->uploadDocuments($id, $request->documents);

        if (!$package) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json([
            'status' => 'success', 
            'message' => 'Documents uploaded successfully', 
            'data' => $package
        ]);
    }

    public function getPending(Request $request)
    {
        return response()->json(['status' => 'success', 'data' => $this->service->listPending($request->only('user_id'))]);
    }
}
