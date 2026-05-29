<?php

namespace App\Http\Controllers;

use App\Services\VisaApiService;
use App\Services\AccountsApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class VisaApplicationController extends Controller
{
    protected $visaService;
    protected $accountsService;

    public function __construct(VisaApiService $visaService, AccountsApiService $accountsService)
    {
        // Access is now controlled by routes/web.php middleware group
        $this->visaService = $visaService;
        $this->accountsService = $accountsService;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        // Fetch all applicants, effectively listing all visa applications processed
        // Fetch applicants where the related application belongs to the current user
        $applications = \App\Models\SalesVisaApplicant::with('application')
                            ->whereHas('application', function($query) {
                                $query->where('user_id', auth()->id());
                            })
                            ->orderBy('created_at', 'desc')
                            ->get();

        return view('visa-applications.index', compact('applications'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $countries = $this->visaService->getCountries();
        Log::info('VisaApplicationController@create: Fetched Countries', ['count' => count($countries), 'data' => $countries]);
        $allCountries = config('countries');
        // Filter heads by active status AND type=customer AND created by the current logged-in user
        $heads = \App\Models\Head::where('status', 'active')->where('type', 'customer')->where('created_by', auth()->id())->get();
        $agents = $this->accountsService->getAgents(auth()->id());
        $suppliers = $this->accountsService->getSuppliers('visa_application');
        $banks = $this->accountsService->getBanks();
        return view('visa-applications.create', compact('countries', 'allCountries', 'heads', 'agents', 'suppliers', 'banks'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        Log::info('Visa App Store Request:', $request->all());

        // Sync payment method and bank overrides to each applicant (for validation consistency)
        if ($request->has('applicants') && is_array($request->input('applicants'))) {
            $applicants = $request->input('applicants');
            foreach ($applicants as $i => $app) {
                if ($request->has('payment_method')) $applicants[$i]['payment_method'] = $request->input('payment_method');
                if ($request->has('bank_id')) $applicants[$i]['bank_id'] = $request->input('bank_id');
                if ($request->has('bank_name')) $applicants[$i]['bank_name'] = $request->input('bank_name');
            }
            $request->merge(['applicants' => $applicants]);
        }

        $request->validate([
            'country_id' => 'required|integer',
            'visa_pack_id' => 'required|integer',
            'agent' => 'required_if:client_type,agent|nullable|string',
            'care_of' => 'nullable|string',
            'head_id' => 'required_if:client_type,customer|nullable|integer',
            'is_inhouse' => 'required|boolean',
            'supplier_id' => 'required_if:is_inhouse,0|nullable|integer',
            'applicants' => 'required|array|min:1',
            'applicants.*.prefix' => 'nullable|string|max:10',
            'applicants.*.f_name' => 'required|string|max:255',
            'applicants.*.l_name' => 'required|string|max:255',
            'applicants.*.passport_no' => 'required|string|max:255',
            'applicants.*.dob' => 'required|date',
            'applicants.*.nationality' => 'required|string|max:255',
            'applicants.*.amount' => 'required|numeric|min:0|regex:/^\d+(\.\d{1,3})?$/',
            'applicants.*.expected_supplier_cost' => 'required_if:is_inhouse,0|nullable|numeric|min:0',
            'applicants.*.iqama_hotel_no' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'applicants.*.email_id' => 'required|email',
            'applicants.*.contact_no' => 'required|string',
            'applicants.*.payment_method' => 'required|in:cash,online,credit,wallet',
            'applicants.*.bank_id'         => 'required_if:applicants.*.payment_method,online|nullable|integer',
            'applicants.*.bank_name'       => 'nullable|string',
            'applicants.*.payment_proof' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            
            // Files validation (basic check, detailed per file below)
            'applicants.*.bank_doc' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'applicants.*.passport_front' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'applicants.*.passport_back' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        $visaPackId = $request->input('visa_pack_id');
        $applicants = $request->input('applicants');
        $successCount = 0;
        $errors = [];

        try {
            foreach ($applicants as $index => $applicantData) {
            // Prepare data for this applicant
            $data = $applicantData;
            $data['visa_pack_id'] = $visaPackId;
            $data['country_id'] = $request->input('country_id'); // Ensure country_id is passed
            $data['client_type'] = $request->input('client_type');
            $data['head_id'] = $request->input('head_id');
            $data['agent_id'] = $request->input('agent_id');
            $data['care_of'] = $request->input('care_of');
            $data['supplier_id'] = $request->input('supplier_id');
            $data['is_inhouse'] = $request->input('is_inhouse');

            $data['payment_method'] = $request->input('payment_method', $applicantData['payment_method'] ?? 'cash');
            $data['bank_id'] = $request->input('bank_id', $applicantData['bank_id'] ?? null);
            $data['bank_name'] = $request->input('bank_name', $applicantData['bank_name'] ?? null);

            // Advance paid is always 0 at creation — all payments go through Receipts (double-entry)
            $payableAmount = (float)$data['amount'];

            // Payment Logic
            $data['payment_status'] = 'pending';
            $data['paid_amount'] = 0;

            // Use the calculated values
            $data['payable_amount'] = $payableAmount;
            $data['advance_paid_amount'] = 0;
            $data['balance_amount'] = $payableAmount;

            // 4. Note: No automatic receipt created. User must create a manual receipt 
            // to clear the balance once payment is verified.



            // Handle file for this applicant
            $files = [];
            
            // Helper to handle multiple file inputs per applicant
            $fileFields = ['bank_doc', 'passport_front', 'passport_back', 'payment_proof', 'iqama_hotel_no'];
            foreach ($fileFields as $field) {
               if ($request->hasFile("applicants.{$index}.{$field}")) {
                    $files[$field] = $request->file("applicants.{$index}.{$field}");
                    unset($data[$field]); // Remove from data array if present
                }
            }

            // Call Service
            $result = $this->visaService->createApplication($data, $files);

            if ($result['success']) {
                $successCount++;
            } else {
                $errors[] = "Applicant " . ($index + 1) . ": " . ($result['message'] ?? 'Unknown error');
            // Notify admins/accounts
            // $this->accountsService->notifyNewApplication($visaApplication);
            }
        }

        // Salesman Profit Calculation (External Supplier)
        if ($request->is_inhouse == '0') {
            $totalProfit = 0;
            foreach ($applicants as $applicant) {
                $cost = isset($applicant['expected_supplier_cost']) ? $applicant['expected_supplier_cost'] : 0;
                $totalProfit += ($applicant['amount'] - $cost);
            }
            if ($totalProfit > 0) {
                \App\Models\User::find(auth()->id())->addProfit($totalProfit);
            }
        }

        if ($successCount == count($applicants)) {
            return redirect()->route('visa-applications.index')
                ->with('success', "$successCount Visa Application(s) submitted successfully.");
        } elseif ($successCount > 0) {
             return redirect()->route('visa-applications.index')
                ->with('warning', "$successCount submitted successfully, but some failed: " . implode(', ', $errors));
        }

        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return back()->withInput()
                ->withErrors($errors)
                ->with('error', 'Failed to submit applications. ' . implode(', ', $errors) . ($e->getMessage() ? ': ' . $e->getMessage() : ''));
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $applicant = \App\Models\SalesVisaApplicant::with('application.user')->findOrFail($id);
        
        if ($applicant->application->user_id !== auth()->id()) {
            abort(403);
        }

        // Resolve Bank Name if missing but we have an ID
        if (empty($applicant->bank_name) && !empty($applicant->bank_id)) {
            $applicant->bank_name = app(\App\Services\AccountsApiService::class)->getBankName($applicant->bank_id);
        }
        
        // Resolve Country Name
        $countries = $this->visaService->getCountries();
        $countryId = $applicant->application->country_id;
        $countryName = $countryId; // Default to ID if not found
        
        foreach ($countries as $country) {
            if ($country['id'] == $countryId) {
                $countryName = $country['country']; // Assuming 'country' is the key for name based on earlier view code
                break;
            }
        }
 
        // Resolve Visa Pack Name
        $visaPacks = $this->visaService->getVisaPacks($countryId);
        $packId = $applicant->application->visa_pack_id;
        $packName = $packId; // Default to ID if not found
 
        foreach ($visaPacks as $pack) {
            if ($pack['id'] == $packId) {
                $packName = $pack['title'] ?? ($pack['visa_type']['title'] ?? 'Pack ' . $pack['id']);
                break;
            }
        }
 
        $supplierName = '-';
        $totalExpectedSupplierCost = 0;
        if (!$applicant->is_inhouse) {
            if ($applicant->supplier_id) {
                $supplierName = app(\App\Services\AccountsApiService::class)->getSupplierName($applicant->supplier_id, 'visa_application');
            }
            $totalExpectedSupplierCost = $applicant->expected_supplier_cost;
        }
 
        return view('visa-applications.show', compact('applicant', 'countryName', 'packName', 'supplierName', 'totalExpectedSupplierCost'));
    }

    /**
     * Get visa packs for a specific country (AJAX).
     *
     * @param  int  $countryId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPacks($countryId)
    {
        $packs = $this->visaService->getVisaPacks($countryId);
        return response()->json([
            'status' => true,
            'data' => $packs
        ]);
    }
}
