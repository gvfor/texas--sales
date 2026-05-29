<?php

namespace App\Http\Controllers;

use App\Models\FlightBooking;
use App\Services\FlightBookingService;
use Illuminate\Http\Request;

class FlightBookingController extends Controller
{
    public function __construct(
        protected FlightBookingService $flightService
    ) {}

    public function index()
    {
        $bookings = $this->flightService->listForUser(auth()->id());
        return view('flights.index', compact('bookings'));
    }

    public function create()
    {
        return view('flights.create', $this->flightService->getCreateFormData(auth()->id()));
    }

    public function store(Request $request)
    {
        $request->validate([
            'client_type'                          => 'required|in:customer,agent',
            'care_of'                              => 'nullable|string',
            'head_id'                              => 'required_if:client_type,customer|nullable|integer',
            'agent'                                => 'required_if:client_type,agent|nullable|string',
            'is_inhouse'                           => 'required|boolean',
            'supplier_id'                          => 'required_if:is_inhouse,0|nullable|integer',
            'from_location'                        => 'required|string',
            'to_location'                          => 'required|string',
            'payment_method'                       => 'required|in:cash,wallet,credit,online',
            'bank_id'                              => 'required_if:payment_method,online|nullable|integer',
            'bank_name'                            => 'nullable|string',
            'passengers'                           => 'required|array|min:1',
            'passengers.*.prefix'                  => 'nullable|string',
            'passengers.*.passenger_name'          => 'required|string|max:255',
            'passengers.*.expected_supplier_cost'  => 'required_if:is_inhouse,0|nullable|numeric|min:0',
            'passengers.*.amount'                  => 'required|numeric|min:0.001|regex:/^\d+(\.\d{1,3})?$/',
            'payment_proof'                        => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        try {
            $data = $request->all();
            if ($request->hasFile('payment_proof')) {
                $data['payment_proof'] = $request->file('payment_proof')->store('payment_proofs/flights', 'public');
            }

            $booking = $this->flightService->createBooking(auth()->id(), $data);

            return redirect()->route('flight-bookings.index')
                ->with('success', 'Flight booking created successfully.');

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return redirect()->back()->withInput()
                ->with('error', 'Error creating flight booking: ' . $e->getMessage());
        }
    }

    public function show(FlightBooking $flightBooking)
    {
        $flightBooking = $this->flightService->findForUser($flightBooking, auth()->id());
        
        // Resolve Bank Name if missing but we have an ID
        if (empty($flightBooking->bank_name) && !empty($flightBooking->bank_id)) {
            $flightBooking->bank_name = app(\App\Services\AccountsApiService::class)->getBankName($flightBooking->bank_id);
        }

        $supplierName = '-';
        $totalExpectedSupplierCost = 0;
        if (!$flightBooking->is_inhouse) {
            $passenger = $flightBooking->passengers->first();
            if ($passenger && $passenger->supplier_id) {
                $supplierName = app(\App\Services\AccountsApiService::class)->getSupplierName($passenger->supplier_id, 'flight_ticket');
            }
            $totalExpectedSupplierCost = $flightBooking->passengers->sum('expected_supplier_cost');
        }
        
        return view('flights.show', compact('flightBooking', 'supplierName', 'totalExpectedSupplierCost'));
    }
}
