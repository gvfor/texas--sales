<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use App\Models\Head;
use App\Services\BookingPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class ReceiptController extends Controller
{
    /**
     * @var BookingPaymentService
     */
    protected $paymentService;

    /**
     * Create a new controller instance.
     *
     * @param BookingPaymentService $paymentService
     */
    public function __construct(BookingPaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Display a listing of receipts.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $search = $request->get('search');
        
        $receipts = Receipt::with('head')
            ->where('created_by', auth()->id())
            ->when($search, function ($query, $search) {
                return $query->where('receipt_id', 'like', "%{$search}%")
                            ->orWhere('narration', 'like', "%{$search}%")
                            ->orWhere('service', 'like', "%{$search}%")
                            ->orWhereHas('head', function ($q) use ($search) {
                                $q->where('name', 'like', "%{$search}%");
                            });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('receipts.index', compact('receipts', 'search'));
    }

    /**
     * Show the form for creating a new receipt.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        $heads = Head::where('created_by', auth()->id())
            ->where('status', 'active')
            ->orderBy('name')
            ->get();
        $services = $this->getServices();
        
        $accountsService = app(\App\Services\AccountsApiService::class);
        $agents = $accountsService->getAgents(auth()->id());
        $banks  = $accountsService->getBanks();

        $preselectedAgentName = $request->get('agent_name');
        $preselectedClientType = $request->get('client_type', 'customer');
        $outstandingBalance = 0;
        
        $bookingId = $request->get('booking_id');
        $serviceKey = $request->get('service');
        
        if ($bookingId && $serviceKey) {
            $booking = null;
            switch ($serviceKey) {
                case 'flights':         $booking = \App\Models\FlightBooking::find($bookingId); break;
                case 'hotels':          $booking = \App\Models\HotelBooking::find($bookingId); break;
                case 'transportations': $booking = \App\Models\Transportation::find($bookingId); break;
                case 'holidays':        $booking = \App\Models\HolidayPackage::find($bookingId); break;
                case 'vfs':             $booking = \App\Models\VfsAppointment::find($bookingId); break;
                case 'others':          $booking = \App\Models\OtherService::find($bookingId); break;
                case 'visas':           $booking = \App\Models\SalesVisaApplicant::find($bookingId); break;
            }
            
            if ($booking) {
                $outstandingBalance = (float) $booking->balance_amount;
            }
        }

        return view('receipts.create', compact(
            'heads', 'services', 'agents', 'banks', 
            'preselectedAgentName', 'preselectedClientType', 'outstandingBalance'
        ));
    }

    /**
     * Store a newly created receipt in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $isAgent = $request->input('client_type') === 'agent';

        $validator = Validator::make($request->all(), [
            'head_id'       => $isAgent ? 'nullable' : 'required|exists:heads,id',
            'agent_name'    => $isAgent ? 'required|string|max:255' : 'nullable|string',
            'client_type'   => 'nullable|in:customer,agent',
            'narration'     => 'required|string|max:255',
            'service'       => 'required|string|max:255',
            'booking_id'    => 'nullable|integer',
            'amount'        => 'required|numeric|min:0|regex:/^\d+(\.\d{1,3})?$/',
            'payment_mode'  => 'required|in:cash,online,wallet',
            'bank_id'       => 'required_if:payment_mode,online',
            'bank_name'     => 'nullable|string',
            'payment_proof' => 'nullable|mimes:jpeg,png,jpg,pdf|max:2048'
        ]);

        // wallet payments are not allowed for agents
        if ($isAgent && $request->payment_mode === 'wallet') {
            return redirect()->back()->withInput()->with('error', 'Wallet payments are not available for Agent receipts.');
        }

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Please fix the validation errors.');
        }

        // Route agent receipts to a separate flow
        if ($isAgent) {
            return $this->storeAgentReceipt($request);
        }

        try {
            // Verify the head belongs to the current user
            $head = Head::where('id', $request->head_id)
                ->where('created_by', auth()->id())
                ->firstOrFail();

            return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $head) {
                // Standard Receipt Flow
                if ($request->service && $request->booking_id) {
                    $bookings = $this->paymentService->getOutstandingBookings($request->service, $head->id);
                    $specificBooking = $bookings->where('id', $request->booking_id)->first();
                    
                    if (!$specificBooking) {
                        throw new \Exception("Selected booking not found or has no outstanding balance.");
                    }
                    
                    $outstanding = $this->paymentService->calculateBookingOutstanding($specificBooking, $request->service);
                    if ($request->amount > $outstanding + 0.001) {
                        throw new \Exception("Amount ({$request->amount}) cannot exceed the booking outstanding balance ({$outstanding} BHD).");
                    }
                }

                $paymentProofPath = null;
                if ($request->hasFile('payment_proof')) {
                    $file = $request->file('payment_proof');
                    $filename = time() . '_' . $file->getClientOriginalName();
                    $paymentProofPath = $file->storeAs('payment_proofs', $filename, 'public');
                }

                // Determine initial status based on payment mode:
                // - wallet: immediate success (internal)
                // - cash: 'collection' (awaiting accountant collection confirmation)
                // - online: 'pending' (awaiting accountant verification + bank deposit)
                $initialStatus = $request->payment_mode === 'wallet'
                    ? 'success'
                    : ($request->payment_mode === 'cash' ? 'collection' : 'pending');

                // If the head is an agent, we MUST populate agent_id to ensure
                // the external Accounts Portal wallet is updated during approval.
                $agentId = null;
                if ($head && $head->type === 'agent') {
                    // Extract numeric ID from AGT-XXX
                    $agentId = (int) str_replace('AGT-', '', $head->user_id);
                }

                $receipt = Receipt::create([
                    'created_by'    => auth()->id(),
                    'head_id'       => $request->head_id,
                    'agent_id'      => $agentId,
                    'narration'     => $request->narration,
                    'service'       => $request->service,
                    'booking_id'    => $request->booking_id ?? null,
                    'amount'        => $request->amount,
                    'payment_mode'  => $request->payment_mode,
                    'bank_id'       => $request->payment_mode === 'online' ? $request->bank_id : null,
                    'bank_name'     => $request->payment_mode === 'online' ? $request->bank_name : null,
                    'payment_proof' => $paymentProofPath,
                    'status'        => $initialStatus,
                ]);

                if ($request->payment_mode === 'wallet') {
                    if ((float) $head->wallet < (float) $request->amount) {
                        throw new \Exception('Insufficient wallet balance.');
                    }
                    $head->decrement('wallet', $request->amount);
                    // Wallet payments are immediate: allocate funds now
                    $this->paymentService->allocateReceipt($receipt);
                }
                // For cash/online: NO immediate allocation.
                // Funds will be allocated when the Accounts Portal verifies the payment
                // and calls POST /api/receipts/{id}/status with status=success + payment_reference.

                $pendingMsg = $request->payment_mode === 'wallet'
                    ? ''
                    : ($request->payment_mode === 'cash'
                        ? ' (Awaiting accountant collection confirmation)'
                        : ' (Awaiting accountant verification)');

                return redirect()->route('receipts')
                    ->with('success', 'Receipt created successfully with ID: ' . $receipt->receipt_id . $pendingMsg);

            });
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', 'Error creating receipt: ' . $e->getMessage());
        }
    }

    /**
     * Handle receipt creation for Agent clients.
     * Agents don't use Heads/wallets — their balance is tracked in the Accounts Portal.
     */
    private function storeAgentReceipt(Request $request)
    {
        try {
            // Resolve agent_id from Accounts Portal by name before entering the DB transaction
            $agentData = null;
            $agentName = $request->agent_name;
            if ($agentName) {
                $accountsService = app(\App\Services\AccountsApiService::class);
                $agentData = $accountsService->getAgentByName($agentName);
            }

            return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $agentData, $agentName) {
                $paymentProofPath = null;
                if ($request->hasFile('payment_proof')) {
                    $file = $request->file('payment_proof');
                    $filename = time() . '_' . $file->getClientOriginalName();
                    $paymentProofPath = $file->storeAs('payment_proofs', $filename, 'public');
                }

                // Agent receipts start as collection (cash) or pending (online) — no wallet option
                $initialStatus = $request->payment_mode === 'cash' ? 'collection' : 'pending';

                $receipt = Receipt::create([
                    'created_by'    => auth()->id(),
                    'head_id'       => null,
                    'agent_id'      => $agentData['id'] ?? null,
                    'agent_name'    => $agentName,
                    'narration'     => $request->narration,
                    'service'       => $request->service,
                    'booking_id'    => $request->booking_id ?? null,
                    'amount'        => $request->amount,
                    'payment_mode'  => $request->payment_mode,
                    'bank_id'       => $request->payment_mode === 'online' ? $request->bank_id : null,
                    'bank_name'     => $request->payment_mode === 'online' ? $request->bank_name : null,
                    'payment_proof' => $paymentProofPath,
                    'status'        => $initialStatus,
                ]);

                $pendingMsg = $request->payment_mode === 'cash'
                    ? ' (Awaiting accountant collection confirmation)'
                    : ' (Awaiting accountant verification)';

                return redirect()->route('receipts')
                    ->with('success', 'Agent receipt created successfully with ID: ' . $receipt->receipt_id . $pendingMsg);
            });
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', 'Error creating agent receipt: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified receipt.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $receipt = Receipt::with('head')
            ->where('id', $id)
            ->where('created_by', auth()->id())
            ->firstOrFail();
        return view('receipts.show', compact('receipt'));
    }

    /**
     * Show the form for editing the specified receipt.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $receipt = Receipt::where('id', $id)
            ->where('created_by', auth()->id())
            ->firstOrFail();
        $heads = Head::where('created_by', auth()->id())
            ->where('status', 'active')
            ->orderBy('name')
            ->get();
        $services = $this->getServices();
        
        return response()->json([
            'receipt' => $receipt,
            'heads' => $heads,
            'services' => $services
        ]);
    }

    /**
     * Update the specified receipt in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $receipt = Receipt::where('id', $id)
            ->where('created_by', auth()->id())
            ->firstOrFail();

        $validator = Validator::make($request->all(), [
            'head_id' => 'required|exists:heads,id',
            'narration' => 'required|string|max:255',
            'service' => 'required|string|max:255',
            'booking_id' => 'nullable|integer',
            'amount' => 'required|numeric|min:0|regex:/^\d+(\.\d{1,3})?$/',
            'payment_mode' => 'required|in:cash,online',
            'bank_id' => 'required_if:payment_mode,online',
            'bank_name' => 'nullable|string',
            'payment_proof' => 'nullable|mimes:jpeg,png,jpg,pdf|max:2048',
            'status' => 'required|in:pending,collection,collected,success'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Please fix the validation errors.');
        }

        try {
            $paymentProofPath = $receipt->payment_proof;
            
            // Handle file upload
            if ($request->hasFile('payment_proof')) {
                // Delete old file if exists
                if ($receipt->payment_proof) {
                    Storage::disk('public')->delete($receipt->payment_proof);
                }
                
                $file = $request->file('payment_proof');
                $filename = time() . '_' . $file->getClientOriginalName();
                $paymentProofPath = $file->storeAs('payment_proofs', $filename, 'public');
            }

            $receipt->update([
                'head_id' => $request->head_id,
                'narration' => $request->narration,
                'service' => $request->service,
                'amount' => $request->amount,
                'payment_mode' => $request->payment_mode,
                'bank_id' => $request->payment_mode === 'online' ? $request->bank_id : null,
                'bank_name' => $request->payment_mode === 'online' ? $request->bank_name : null,
                'payment_proof' => $paymentProofPath,
                'status' => $request->status
            ]);

            return redirect()->route('receipts')
                ->with('success', 'Receipt updated successfully!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error updating receipt: ' . $e->getMessage());
        }
    }

    /**
     * Update receipt status
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function updateStatus(Request $request, $id)
    {
        try {
            return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $id) {
                $receipt = Receipt::where('id', $id)
                    ->where('created_by', auth()->id())
                    ->firstOrFail();

                $oldStatus = $receipt->status;
                $newStatus = $request->status;

                // Only proceed if status actually changed
                if ($oldStatus !== $newStatus) {
                    $receipt->update(['status' => $newStatus]);
                    
                    // Explicitly allocate here since we are removing the Observer hook
                    if ($newStatus === 'success') {
                        $paymentService = app(\App\Services\BookingPaymentService::class);
                        $paymentService->allocateReceipt($receipt->fresh());
                    }
                }

                return redirect()->route('receipts')
                    ->with('success', 'Receipt status updated to ' . ucfirst($newStatus) . ' successfully!');
            });
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error updating status: ' . $e->getMessage());
        }
    }

    /**
     * Get list of services
     *
     * @return array
     */
    public function getServices()
    {
        return [
            'wallet_deposit'  => 'Wallet Deposit',
            'flights'         => 'Flights',
            'hotels'          => 'Hotels',
            'visas'           => 'Visas',
            'transportations' => 'Transportations',
            'holidays'        => 'Holiday Packages',
            'vfs'             => 'VFS Appointments',
            'others'          => 'Other Services',
        ];
    }


    /**
     * Get booking options for frontend dropdown
     */
    public function getBookingOptions($headId, $service)
    {
        $head = Head::findOrFail($headId);
        $bookings = $this->paymentService->getOutstandingBookings($service, $head->id);
        
        $options = [];
        $totalOutstanding = 0;

        foreach ($bookings as $booking) {
            $outstanding = $this->paymentService->calculateBookingOutstanding($booking, $service);
            if ($outstanding <= 0) continue;

            $totalOutstanding += $outstanding;
            $label = '';
            $date = '';

            switch ($service) {
                case 'flights':
                    $pnr = $booking->pnr ?? $booking->ticket_no ?? 'No PNR';
                    $passengers = $booking->passengers->count();
                    $label = "{$booking->booking_ref} - PNR: $pnr ($passengers Pax)";
                    $date = $booking->created_at->format('d M Y');
                    break;
                case 'hotels':
                    $label = $booking->booking_ref . ' - ' . ($booking->hotel_name ?? 'Hotel Booking');
                    if ($booking->check_in) $label .= ' (' . $booking->check_in . ')';
                    $date = $booking->created_at->format('d M Y');
                    break;
                case 'visas':
                    $label = trim(($booking->f_name ?? '') . ' ' . ($booking->l_name ?? ''));
                    $label = $label ? "$label ({$booking->booking_ref})" : $booking->booking_ref;
                    $label .= ' (' . ($booking->passport_no ?? '-') . ')';
                    $date = $booking->created_at->format('d M Y');
                    break;
                case 'transportations':
                    $label = $booking->booking_ref . ' - ' . ($booking->vehicle ?? 'Transport');
                    if ($booking->pickup) $label .= ' from ' . $booking->pickup;
                    $date = $booking->created_at->format('d M Y');
                    break;
                case 'holidays':
                    $label = $booking->booking_ref . ' - ' . ($booking->name ?? 'Holiday Package');
                    $date = $booking->created_at->format('d M Y');
                    break;
                case 'vfs':
                    $label = trim($booking->name ?? $booking->booking_ref);
                    if ($booking->appointment_date) $label .= ' on ' . $booking->appointment_date;
                    $date = $booking->created_at->format('d M Y');
                    break;
                case 'others':
                    $label = $booking->booking_ref . ' - ' . ($booking->service_name ?? 'Other Service');
                    $date = $booking->created_at->format('d M Y');
                    break;
            }

            $options[] = [
                'id' => $booking->id,
                'label' => "$label - $date",
                'amount' => $outstanding
            ];
        }

        return response()->json([
            'options' => $options,
            'total' => $totalOutstanding
        ]);
    }
}