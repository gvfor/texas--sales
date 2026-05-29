<?php

namespace App\Http\Controllers;

use App\Models\Head;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class HeadController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    protected $accountsService;

    public function __construct(\App\Services\AccountsApiService $accountsService)
    {
        // Access is now controlled by routes/web.php middleware group // Ensure auth middleware is applied
        $this->accountsService = $accountsService;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $search = $request->get('search');
        
        // 1. Fetch External Agents and seamlessly sync them into our local DB
        try {
            $agents = $this->accountsService->getAgents(auth()->id());
            foreach ($agents as $agent) {
                 \App\Models\Head::updateOrCreate(
                     ['user_id' => 'AGT-' . str_pad($agent['id'], 3, '0', STR_PAD_LEFT)],
                     [
                         'created_by' => auth()->id(), // Tie them to this salesman
                         'type' => 'agent',
                         'first_name' => $agent['first_name'] ?? '',
                         'last_name' => $agent['last_name'] ?? '',
                         'mobile_no' => $agent['phone_no'] ?? 'N/A',
                         'email' => $agent['email_id'] ?? ($agent['email'] ?? 'N/A'),
                         'nationality' => $agent['nationality'] ?? ($agent['country'] ?? 'N/A'),
                         'address' => $agent['address'] ?? 'N/A',
                         'wallet' => $agent['wallet'] ?? 0,
                         'balance_amount' => $agent['balance_amount'] ?? 0,
                         'status' => 'active',
                     ]
                 );
            }
        } catch (\Exception $e) {
            \Log::error('Failed to auto-sync external agents into heads: ' . $e->getMessage());
        }

        // 2. Fetch all Heads (now inherently including the freshly synced External Agents!)
        $heads = Head::where('created_by', auth()->id())
            ->when($search, function ($query, $search) {
                return $query->where(\Illuminate\Support\Facades\DB::raw("CONCAT(first_name, ' ', last_name)"), 'like', "%{$search}%")
                            ->orWhere('user_id', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('mobile_no', 'like', "%{$search}%");
            })
            ->orderBy('created_at', 'desc')
            ->get();
        
        $mergedHeads = $heads;

        // Get all nationalities for dropdown
        $nationalities = $this->getNationalities();

        // Unified Balance (Wallet - Outstanding)
        $totalOutstanding = Head::where('created_by', auth()->id())->sum('balance_amount');
        $totalWallet = Head::where('created_by', auth()->id())->sum('wallet');
        $totalNetBalance = $totalWallet - $totalOutstanding;
        
        return view('heads.index', [
            'heads'            => $mergedHeads,
            'nationalities'    => $nationalities,
            'search'           => $search,
            'totalNetBalance'  => $totalNetBalance,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // Trim inputs to handle accidental spaces
        $input = $request->all();
        if (isset($input['email'])) {
            $input['email'] = trim($input['email']);
        }
        if (isset($input['first_name'])) {
            $input['first_name'] = trim($input['first_name']);
        }
        if (isset($input['last_name'])) {
            $input['last_name'] = trim($input['last_name']);
        }

        $validator = Validator::make($input, [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'type' => 'required|in:customer,agent',
            'mobile_no' => 'required|string|max:20',
            'email' => 'required|email|unique:heads,email',
            'nationality' => 'required|string|max:100',
            'address' => 'required|string'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Please fix the validation errors.');
        }

        try {
            $head = Head::create([
                'created_by' => auth()->id(),
                'type' => $input['type'],
                'first_name' => $input['first_name'],
                'last_name' => $input['last_name'],
                'mobile_no' => $input['mobile_no'],
                'email' => $input['email'],
                'nationality' => $input['nationality'],
                'address' => $input['address'],
                'balance_amount' => 0.000,
                'status' => 'active'
            ]);

            return redirect()->route('heads')
                ->with('success', 'Head created successfully with User ID: ' . $head->user_id);
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error creating head: ' . $e->getMessage());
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
        $head = Head::with(['ledgers' => function($q) {
            $q->orderBy('created_at', 'desc');
        }])->findOrFail($id);
        
        // Ensure valid access
        if ($head->created_by !== auth()->id()) {
            abort(403);
        }

        // Use the new standardized balance
        $totalOutstanding = $head->balance_amount;
        
        // Fetch ledger history
        $ledgerEntries = $head->ledgers;

        // Fetch receipt history for this head
        $receipts = \App\Models\Receipt::where('head_id', $head->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // Wallet deposits don't go into the HeadLedger to avoid messing up balance_amount.
        // We inject them here so they show up in the Transaction Ledger UI.
        $walletDeposits = $receipts->where('service', 'wallet_deposit');
        
        $mergedLedger = collect();
        foreach ($ledgerEntries as $entry) {
            $mergedLedger->push((object)[
                'created_at' => $entry->created_at,
                'service_type' => strtolower($entry->service_type),
                'service_id' => $entry->service_id,
                'description' => $entry->description,
                'debit' => $entry->debit,
                'credit' => $entry->credit,
            ]);
        }

        foreach ($walletDeposits as $deposit) {
            $mergedLedger->push((object)[
                'created_at' => $deposit->created_at,
                'service_type' => 'wallet_deposit',
                'service_id' => $deposit->id,
                'description' => 'Wallet Deposit: ' . $deposit->receipt_id . ($deposit->narration ? ' - ' . $deposit->narration : ''),
                'debit' => 0,
                'credit' => $deposit->amount,
            ]);
        }

        $ledgerEntries = $mergedLedger->sortByDesc('created_at')->values();

        // Map service breakdown keys to receipt service names
        $serviceReceiptMap = [
            'flights' => 'flights',
            'hotels'  => 'hotels',
            'visas'   => 'visas',
            'vfs'     => 'vfs',
            'holidays'=> 'holidays',
            'transportations' => 'transportations',
            'others'  => 'others',
        ];

        return view('heads.show', compact(
            'head', 'totalOutstanding', 'ledgerEntries',
            'receipts', 'serviceReceiptMap'
        ));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $head = Head::where('id', $id)
            ->where('created_by', auth()->id())
            ->firstOrFail();
        $nationalities = $this->getNationalities();
        return response()->json(['head' => $head, 'nationalities' => $nationalities]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $head = Head::where('id', $id)
            ->where('created_by', auth()->id())
            ->firstOrFail();

        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'type' => 'required|in:customer,agent',
            'mobile_no' => 'required|string|max:20',
            'email' => 'required|email|unique:heads,email,' . $id,
            'nationality' => 'required|string|max:100',
            'address' => 'required|string'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Please fix the validation errors.');
        }

        try {
            $head->update([
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'type' => $request->type,
                'mobile_no' => $request->mobile_no,
                'email' => $request->email,
                'nationality' => $request->nationality,
                'address' => $request->address,
            ]);

            return redirect()->route('heads')
                ->with('success', 'Head updated successfully!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error updating head: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        try {
            $head = Head::where('id', $id)
                ->where('created_by', auth()->id())
                ->firstOrFail();
            $head->delete();

            return redirect()->route('heads')
                ->with('success', 'Head deleted successfully!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error deleting head: ' . $e->getMessage());
        }
    }



    /**
     * Get list of nationalities
     */

    /**
     * Get list of nationalities
     *
     * @return array
     */
    private function getNationalities()
    {
        return config('countries');
    }

    /**
     * Return head wallet and balance info as JSON (for AJAX)
     */
    public function getHeadInfo($id)
    {
        $head = Head::where('id', $id)
            ->where('created_by', auth()->id())
            ->firstOrFail();

        return response()->json([
            'id'               => $head->id,
            'name'             => $head->name,
            'balance'          => $head->net_balance,
            'formatted_balance'=> $head->formatted_net_balance,
            'wallet'           => (float) $head->wallet,
            'formatted_wallet' => $head->formatted_wallet,
            'net_balance'      => $head->net_balance,
            'formatted_net_balance' => $head->formatted_net_balance,
        ]);
    }

    /**
     * Return agent wallet and balance info (via linked Head record) as JSON
     */
    public function getAgentInfo($agentId)
    {
        $agent = $this->accountsService->getAgentById($agentId);

        if (!$agent) {
             return response()->json(['error' => 'Agent not found in accounts portal'], 404);
        }

        $wallet = isset($agent['wallet']) ? (float) $agent['wallet'] : 0.000;
        $balance = isset($agent['balance_amount']) ? (float) $agent['balance_amount'] : (isset($agent['balance']) ? (float) $agent['balance'] : 0.000);
        $name = isset($agent['name']) ? $agent['name'] : trim(($agent['first_name'] ?? '') . ' ' . ($agent['last_name'] ?? ''));

        $netBalance = $wallet - $balance;

        return response()->json([
            'id'               => $agent['id'],
            'agent_id'         => $agentId,
            'name'             => $name,
            'balance'          => $netBalance,
            'formatted_balance'=> number_format($netBalance, 3) . ' BHD',
            'wallet'           => $wallet,
            'formatted_wallet' => number_format($wallet, 3) . ' BHD',
            'net_balance'      => $netBalance,
            'formatted_net_balance' => number_format($netBalance, 3) . ' BHD',
        ]);
    }

    /**
     * Return supplier wallet info as JSON (for AJAX on create pages)
     */
    public function getSupplierInfo($id)
    {
        $supplier = $this->accountsService->getSupplierById($id);

        if (!$supplier) {
            return response()->json(['error' => 'Supplier not found'], 404);
        }

        $wallet       = (float)($supplier['wallet'] ?? 0);
        $creditWallet = (float)($supplier['credit_wallet'] ?? 0);

        return response()->json([
            'id'               => $supplier['id'],
            'name'             => $supplier['name'] ?? $supplier['code'] ?? '',
            'wallet'           => $wallet,
            'credit_wallet'    => $creditWallet,
            'formatted_wallet' => number_format($wallet, 3) . ' BHD',
        ]);
    }
}
