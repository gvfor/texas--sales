<?php

namespace App\Http\Controllers;

use App\Services\TransportationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TransportationController extends Controller
{
    public function __construct(
        protected TransportationService $transportService
    ) {}

    public function index()
    {
        $transportations = $this->transportService->listForUser(auth()->id());
        return view('transportations.index', compact('transportations'));
    }

    public function create()
    {
        return view('transportations.create', $this->transportService->getCreateFormData(auth()->id()));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'prefix'                 => 'nullable|string',
            'name'                   => 'required|string|max:255',
            'care_of'                => 'nullable|string',
            'client_type'            => 'required|string|in:customer,agent',
            'head_id'                => 'required_if:client_type,customer|nullable|integer',
            'agent'                  => 'required_if:client_type,agent|nullable|string',
            'is_inhouse'             => 'required|boolean',
            'supplier_id'            => 'required_if:is_inhouse,0|nullable|integer',
            'expected_supplier_cost' => 'required_if:is_inhouse,0|nullable|numeric|min:0',
            'pickup'                 => 'required|string',
            'drop'                   => 'required|string',
            'drop_date'              => 'required|date',
            'drop_time'              => 'required',
            'amount'                 => 'required|numeric|min:0|regex:/^\d+(\.\d{1,3})?$/',
            'payment_method'         => 'required|string|in:cash,wallet,credit,online',
            'bank_id'                => 'required_if:payment_method,online|nullable|integer',
            'bank_name'              => 'nullable|string',
            'vehicle'                => 'nullable|string',
            'payment_proof'          => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            $data = $request->all();
            if ($request->hasFile('payment_proof')) {
                $data['payment_proof'] = $request->file('payment_proof')->store('payment_proofs/transportations', 'public');
            }

            $this->transportService->createBooking(auth()->id(), $data);

            return redirect()->route('transportations.index')
                ->with('success', 'Transportation booking created successfully.');

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return redirect()->back()->withInput()
                ->with('error', 'Error creating transportation: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $transportation = $this->transportService->findOwnedByUser($id, auth()->id());
        
        $supplierName = '-';
        $totalExpectedSupplierCost = 0;
        if (!$transportation->is_inhouse) {
            if ($transportation->supplier_id) {
                $supplierName = app(\App\Services\AccountsApiService::class)->getSupplierName($transportation->supplier_id, 'transportation');
            }
            $totalExpectedSupplierCost = $transportation->expected_supplier_cost;
        }
        
        return view('transportations.show', compact('transportation', 'supplierName', 'totalExpectedSupplierCost'));
    }

    public function edit($id)
    {
        $transportation = $this->transportService->findOwnedByUser($id, auth()->id());

        if ($transportation->is_edited) {
            return redirect()->route('transportations.show', $transportation->id)
                ->with('error', 'Booking has already been edited once. Further editing is restricted.');
        }

        return view('transportations.edit', array_merge(
            ['transportation' => $transportation],
            $this->transportService->getEditFormData(auth()->id())
        ));
    }

    public function update(Request $request, $id)
    {
        $transportation = $this->transportService->findOwnedByUser($id, auth()->id());

        if ($request->has('status')) {
            $request->validate(['status' => 'required|string|in:completed,cancelled,pending']);

            $this->transportService->updateStatus($transportation, $request->status);
            $message = 'Transportation booking status updated to ' . ucfirst($request->status) . '.';

            return redirect()->route('transportations.show', $transportation->id)->with('success', $message);
        }

        $validator = Validator::make($request->all(), [
            'drop_date' => 'required|date',
            'drop_time' => 'required',
            'amount'    => 'required|numeric|min:0|regex:/^\d+(\.\d{1,3})?$/',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            $this->transportService->updateFields($transportation, $request->only('drop_date', 'drop_time', 'amount'));

            return redirect()->route('transportations.show', $transportation->id)
                ->with('success', 'Transportation booking updated successfully.');

        } catch (\Exception $e) {
            return redirect()->route('transportations.show', $transportation->id)
                ->with('error', $e->getMessage());
        }
    }
}
