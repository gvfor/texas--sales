<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\VfsAppointmentApiQueryService;
use Illuminate\Http\Request;

class VfsAppointmentApiController extends Controller
{
    protected $service;

    public function __construct(VfsAppointmentApiQueryService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        return response()->json(['status' => 'success', 'data' => $this->service->list($request->only('user_id', 'status', 'ids'))]);
    }

    public function show($id)
    {
        $appointment = $this->service->find($id);

        if (!$appointment) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $appointment]);
    }

    public function updateProcessingStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,completed,cancelled',
            'vfs_doc' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'verified_reciept' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'rejected_reciept' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ]);

        $data = ['processing_status' => $request->status];

        // Handle File Uploads
        if ($request->hasFile('vfs_doc')) {
            $data['vfs_doc'] = $request->file('vfs_doc')->store('vfs_docs', 'public');
        }
        if ($request->hasFile('verified_reciept')) {
            $data['verified_reciept'] = $request->file('verified_reciept')->store('vfs_docs', 'public');
        }
        if ($request->hasFile('rejected_reciept')) {
            $data['rejected_reciept'] = $request->file('rejected_reciept')->store('vfs_docs', 'public');
        }

        $appointment = $this->service->updateProcessingStatus($id, $data);

        if (!$appointment) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'message' => 'Processing status updated successfully', 'data' => $appointment]);
    }

    public function updatePaymentStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string|in:pending,success,failed,cancelled,collection,collected,paid',
            'cost'   => 'nullable|numeric',
        ]);

        $appointment = $this->service->updatePaymentStatus(
            $id,
            $request->status,
            $request->payment_reference,
            $request->has('cost') ? (float) $request->cost : null
        );

        if (!$appointment) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'message' => 'Payment status updated successfully', 'data' => $appointment]);
    }

    public function getPending(Request $request)
    {
        return response()->json(['status' => 'success', 'data' => $this->service->listPending($request->only('user_id'))]);
    }

    public function updateAppointment(Request $request, $id)
    {
        $validated = $request->validate([
            'appointment_date' => 'nullable|date',
            'appointment_time' => 'nullable',
            'description'      => 'nullable|string',
        ]);

        $appointment = $this->service->update($id, $validated);

        if (!$appointment) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'message' => 'Appointment details updated successfully', 'data' => $appointment]);
    }

    public function process(Request $request, $id)
    {
        $request->validate([
            'vfs_app_id' => 'required|string|max:50',
            'govt_fees' => 'nullable|array',
            'govt_fees.*.amount' => 'nullable|numeric|min:0',
            'govt_fees.*.transaction_no' => 'nullable|string',
            'govt_fees.*.payment_proof' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'govt_fees.*.govt_fee_description' => 'nullable|string|max:255',
        ]);

        $appointment = $this->service->process($id, $request->vfs_app_id, $request->govt_fees ?? []);

        if (!$appointment) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'message' => 'Appointment processing started', 'data' => $appointment]);
    }

    public function updateVfsId(Request $request, $id)
    {
        $request->validate([
            'vfs_app_id' => 'required|string|max:50',
        ]);

        $appointment = $this->service->updateVfsId($id, $request->vfs_app_id);

        if (!$appointment) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'message' => 'VFS Application ID updated', 'data' => $appointment]);
    }
}
