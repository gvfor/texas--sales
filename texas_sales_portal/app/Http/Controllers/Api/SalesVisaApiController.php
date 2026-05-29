<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SalesVisaApiService;
use Illuminate\Http\Request;

class SalesVisaApiController extends Controller
{
    /**
     * @var SalesVisaApiService
     */
    protected $salesVisaService;

    public function __construct(SalesVisaApiService $salesVisaService)
    {
        $this->salesVisaService = $salesVisaService;
    }

    public function index(Request $request)
    {
        $applications = $this->salesVisaService->listApplications($request->only('user_id', 'ids'));

        return response()->json(['status' => 'success', 'data' => $applications]);
    }

    public function show($id)
    {
        $application = $this->salesVisaService->findApplication($id);

        if (!$application) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $application]);
    }

    public function updateProcessingStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string|in:pending,success,failed,cancelled,collection,collected,paid',
            'note'   => 'nullable|string',
        ]);

        $application = $this->salesVisaService->updateProcessingStatus($id, $request->status, $request->note);

        if (!$application) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'message' => 'Processing Status Updated', 'data' => $application]);
    }

    public function updatePaymentStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string|in:pending,success,failed,cancelled,collection,collected,paid',
        ]);

        $application = $this->salesVisaService->updatePaymentStatus($id, $request->status);

        if (!$application) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'message' => 'Payment Status Updated', 'data' => $application]);
    }

    public function getPendingPayments(Request $request)
    {
        $pendingPayments = $this->salesVisaService->getPendingPayments();

        return response()->json(['status' => 'success', 'data' => $pendingPayments]);
    }

    public function verifyPayment(Request $request, $applicantId)
    {
        $request->validate([
            'payment_reference' => 'nullable|string',
            'status'            => 'required|in:paid,success,rejected',
            'confirmed_by'      => 'required|integer',
            'amount'            => 'nullable|numeric|min:0',
        ]);

        $applicant = $this->salesVisaService->verifyPayment(
            $applicantId,
            $request->status,
            $request->payment_reference,
            $request->confirmed_by,
            $request->has('amount') ? (float) $request->amount : null
        );

        if (!$applicant) {
            return response()->json(['status' => 'error', 'message' => 'Applicant Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'message' => 'Payment Verified Successfully']);
    }

    public function updateVisaAppId(Request $request, $applicantId)
    {
        $request->validate([
            'visa_app_id'  => 'required|string',
            'processed_by' => 'required|integer',
            'govt_fee_amount' => 'nullable|numeric|min:0',
            'govt_fee_transaction_no' => 'nullable|string',
            'govt_fee_payment_proof' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'govt_fees' => 'nullable|array',
            'govt_fees.*.amount' => 'nullable|numeric|min:0',
            'govt_fees.*.transaction_no' => 'nullable|string',
            'govt_fees.*.payment_proof' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'govt_fees.*.existing_payment_proof' => 'nullable|string',
            'govt_fees.*.govt_fee_description' => 'nullable|string',
        ]);

        $govtFees = $request->input('govt_fees', []);
        $govtFeesFiles = $request->file('govt_fees', []);

        // Specially merge multipart files into parallel index array
        foreach ($govtFeesFiles as $index => $fileData) {
            if (isset($fileData['payment_proof'])) {
                if (!isset($govtFees[$index])) {
                    $govtFees[$index] = [];
                }
                $govtFees[$index]['payment_proof'] = $fileData['payment_proof'];
            }
        }

        $applicant = $this->salesVisaService->updateVisaAppId(
            $applicantId,
            $request->visa_app_id,
            $request->processed_by,
            $request->govt_fee_amount,
            $request->govt_fee_transaction_no,
            $request->file('govt_fee_payment_proof'),
            $govtFees
        );

        if (!$applicant) {
            return response()->json(['status' => 'error', 'message' => 'Applicant Not Found'], 404);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Visa Application ID Updated Successfully',
            'data'    => $applicant,
        ]);
    }

    public function editVisaAppId(Request $request, $applicantId)
    {
        $request->validate([
            'visa_app_id'  => 'required|string',
        ]);

        $applicant = $this->salesVisaService->editVisaAppId(
            $applicantId,
            $request->visa_app_id
        );

        if (!$applicant) {
            return response()->json(['status' => 'error', 'message' => 'Applicant Not Found'], 404);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Visa Application ID Edited Successfully',
            'data'    => $applicant,
        ]);
    }

    public function approveApplication(Request $request, $id)
    {
        $request->validate([
            'visa_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'desc_note'     => 'nullable|string',
            'processed_by'  => 'required|integer',
        ]);

        if (!$request->hasFile('visa_document')) {
            return response()->json(['status' => 'error', 'message' => 'Document is required'], 422);
        }

        $application = $this->salesVisaService->approveApplication(
            $id,
            $request->file('visa_document'),
            $request->desc_note,
            $request->processed_by
        );

        if (!$application) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'message' => 'Application Approved Successfully']);
    }

    public function rejectApplication(Request $request, $id)
    {
        $request->validate([
            'rejection_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'desc_note'         => 'required|string',
            'refund_note'       => 'nullable|string',
            'processed_by'      => 'required|integer',
        ]);

        if (!$request->hasFile('rejection_document')) {
            return response()->json(['status' => 'error', 'message' => 'Document is required'], 422);
        }

        $application = $this->salesVisaService->rejectApplication(
            $id,
            $request->file('rejection_document'),
            $request->desc_note,
            $request->refund_note,
            $request->processed_by
        );

        if (!$application) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'message' => 'Application Rejected']);
    }
}