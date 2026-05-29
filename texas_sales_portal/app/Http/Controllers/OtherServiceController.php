<?php

namespace App\Http\Controllers;

use App\Services\OtherServiceBookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OtherServiceController extends Controller
{
    public function __construct(
        protected OtherServiceBookingService $serviceBooking
    ) {}

    public function index()
    {
        $services = $this->serviceBooking->listForUser(auth()->id());
        return view('other-services.index', compact('services'));
    }

    public function create()
    {
        return view('other-services.create', $this->serviceBooking->getCreateFormData(auth()->id()));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'prefix'                 => 'nullable|string',
            'name'                   => 'required|string|max:255',
            'client_type'            => 'required|in:customer,agent',
            'care_of'                => 'nullable|string',
            'head_id'                => 'required_if:client_type,customer|nullable|exists:heads,id',
            'agent'                  => 'required_if:client_type,agent|nullable|string',
            'is_inhouse'             => 'required|boolean',
            'supplier_id'            => 'required_if:is_inhouse,0|nullable|integer',
            'expected_supplier_cost' => 'required_if:is_inhouse,0|nullable|numeric|min:0',
            'service_name'           => 'required|string',
            'narration'              => 'nullable|string',
            'amount'                 => 'required|numeric|min:0|regex:/^\d+(\.\d{1,3})?$/',
            'payment_method'         => 'required|string|in:cash,wallet,credit,online',
            'bank_id'                => 'required_if:payment_method,online|nullable|integer',
            'bank_name'              => 'nullable|string',
            'status'                 => 'required|string|in:pending,confirmed,success,failed,cancelled,collection,collected',
            'payment_proof'          => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            $data = $request->all();
            if ($request->hasFile('payment_proof')) {
                $data['payment_proof'] = $request->file('payment_proof')->store('payment_proofs/other-services', 'public');
            }

            $this->serviceBooking->createService(auth()->id(), $data);

            return redirect()->route('other-services.index')
                ->with('success', 'Service booking created successfully.');

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return redirect()->back()->withInput()
                ->with('error', 'Error creating service: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $service = $this->serviceBooking->findForUser($id, auth()->id());
        
        $supplierName = '-';
        $totalExpectedSupplierCost = 0;
        if (!$service->is_inhouse) {
            if ($service->supplier_id) {
                $supplierName = app(\App\Services\AccountsApiService::class)->getSupplierName($service->supplier_id, 'other_services');
            }
            $totalExpectedSupplierCost = $service->expected_supplier_cost;
        }
        
        return view('other-services.show', compact('service', 'supplierName', 'totalExpectedSupplierCost'));
    }
}
