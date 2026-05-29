<?php

namespace App\Http\Controllers;

use App\Models\HotelBooking;
use App\Services\HotelBookingService;
use Illuminate\Http\Request;

class HotelBookingController extends Controller
{
    public function __construct(
        protected HotelBookingService $hotelService
    ) {}

    public function index()
    {
        $bookings = $this->hotelService->listForUser(auth()->id());
        return view('hotels.index', compact('bookings'));
    }

    public function create()
    {
        return view('hotels.create', $this->hotelService->getCreateFormData(auth()->id()));
    }

    public function store(Request $request)
    {
        $request->validate([
            'prefix'                  => 'nullable|string',
            'guest_name'              => 'required|string|max:255',
            'care_of'                 => 'nullable|string',
            'head_id'                 => 'required_if:client_type,customer|nullable|integer',
            'agent'                   => 'required_if:client_type,agent|nullable|string',
            'is_inhouse'              => 'required|boolean',
            'supplier_id'             => 'required_if:is_inhouse,0|nullable|integer',
            'expected_supplier_cost'  => 'required_if:is_inhouse,0|nullable|numeric|min:0',
            'country'                 => 'required|string',
            'days'                    => 'required|integer|min:1',
            'check_in_date'           => 'required|date',
            'amount'                  => 'required|numeric|min:0.001|regex:/^\d+(\.\d{1,3})?$/',
            'payment_method'          => 'required|string|in:cash,wallet,credit,online',
            'bank_id'                 => 'required_if:payment_method,online|nullable|integer',
            'bank_name'               => 'nullable|string',
            'order_status'            => 'required|string|in:pending,processing,success,failed,confirmed,cancelled,collection,collected',
            'payment_proof'           => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        try {
            $data = $request->all();
            if ($request->hasFile('payment_proof')) {
                $data['payment_proof'] = $request->file('payment_proof')->store('payment_proofs/hotels', 'public');
            }

            $this->hotelService->createBooking(auth()->id(), $data);

            return redirect()->route('hotel-bookings.index')
                ->with('success', 'Hotel booking created successfully.');

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return redirect()->back()->withInput()
                ->with('error', 'Error creating hotel booking: ' . $e->getMessage());
        }
    }

    public function show(HotelBooking $hotelBooking)
    {
        $hotelBooking = $this->hotelService->findForUser($hotelBooking, auth()->id());
        
        $supplierName = '-';
        $totalExpectedSupplierCost = 0;
        if (!$hotelBooking->is_inhouse) {
            if ($hotelBooking->supplier_id) {
                $supplierName = app(\App\Services\AccountsApiService::class)->getSupplierName($hotelBooking->supplier_id, 'hotel_booking');
            }
            $totalExpectedSupplierCost = $hotelBooking->expected_supplier_cost;
        }
        
        return view('hotels.show', compact('hotelBooking', 'supplierName', 'totalExpectedSupplierCost'));
    }
}
