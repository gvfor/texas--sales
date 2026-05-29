<?php

namespace App\Http\Controllers;

use App\Services\HolidayPackageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class HolidayPackageController extends Controller
{
    public function __construct(
        protected HolidayPackageService $packageService
    ) {}

    /**
     * Display a listing of holiday packages.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $search   = $request->get('search');
        $packages = $this->packageService->listForUser(auth()->id(), $search);

        return view('holiday-packages.index', compact('packages', 'search'));
    }

    /**
     * Show the form for creating a new holiday package.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('holiday-packages.create', $this->packageService->getCreateFormData(auth()->id()));
    }

    /**
     * Store a newly created holiday package in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        \Illuminate\Support\Facades\Log::info('Holiday Package Store Request Data:', $request->all());
        $validator = Validator::make($request->all(), [
            'client_type' => 'required|in:customer,agent',
            'head_id' => 'required_if:client_type,customer|nullable|exists:heads,id',
            'agent' => 'required_if:client_type,agent|nullable|string|max:255',
            'prefix' => 'required|in:Mr,Mrs,Ms,Dr',
            'passenger_name' => 'required|string|max:255',
            'is_inhouse' => 'required|boolean',
            'supplier_id' => 'required_if:is_inhouse,0|nullable|integer',
            'expected_supplier_cost' => 'required_if:is_inhouse,0|nullable|numeric|min:0',
            'country' => 'required|string|max:255',
            'days' => 'required|integer|min:1',
            'amount' => 'required|numeric|min:0|regex:/^\d+(\.\d{1,3})?$/',
            'payment_mode' => 'required|in:cash,online,wallet,credit',
            'bank_id' => 'required_if:payment_mode,online|nullable|integer',
            'bank_name' => 'nullable|string',
            'payment_proof' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Please fix the validation errors.');
        }

        try {
            $package = $this->packageService->createPackage(
                auth()->id(),
                $request->except('payment_proof'),
                $request->file('payment_proof')
            );

            return redirect()->route('holidaypackages')
                ->with('success', 'Holiday Package created successfully with Booking ID: ' . $package->booking_id);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->back()->withInput()
                ->with('error', 'The selected customer does not belong to your account.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return redirect()->back()->withInput()
                ->with('error', 'Error creating holiday package: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified holiday package.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $package = $this->packageService->findForUser($id, auth()->id());
 
        $supplierName = '-';
        $totalExpectedSupplierCost = 0;
        if (!$package->is_inhouse) {
            if ($package->supplier_id) {
                $supplierName = app(\App\Services\AccountsApiService::class)->getSupplierName($package->supplier_id, 'holiday_packages');
            }
            $totalExpectedSupplierCost = $package->expected_supplier_cost;
        }
 
        return view('holiday-packages.show', compact('package', 'supplierName', 'totalExpectedSupplierCost'));
    }
}
