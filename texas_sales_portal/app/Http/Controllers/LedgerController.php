<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Receipt;
use App\Models\Deposit;
use Illuminate\Support\Facades\Auth;

class LedgerController extends Controller
{
    public function __construct()
    {
        // Access is now controlled by routes/web.php middleware group
    }

    public function index()
    {
        $user = Auth::user();

        // 1. Fetch Receipts (Cash In)
        $receipts = Receipt::where('created_by', $user->id)
            ->select('id', 'amount', 'created_at as date', 'narration', 'service as description')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($item) {
                $item->type = 'receipt';
                $item->credit = $item->amount;
                $item->debit = 0;
                // Ensure date is Carbon
                $item->date = \Carbon\Carbon::parse($item->date);
                return $item;
            });

        // 2. Fetch Deposits (Cash Out)
        $deposits = Deposit::where('user_id', $user->id)
            ->select('id', 'amount', 'date', 'narration', 'type as deposit_type', 'status')
            ->orderBy('date', 'desc')
            ->get()
            ->map(function ($item) {
                $item->type = 'deposit';
                $item->credit = 0;
                $item->debit = $item->amount;
                $item->description = 'Deposit to ' . ucfirst($item->deposit_type);
                 // Ensure date is Carbon
                $item->date = \Carbon\Carbon::parse($item->date);
                return $item;
            });

        // 3. Merge and Sort
        $transactions = $receipts->concat($deposits)->sortByDesc('date');

        // 4. Calculate Running Balance (Reverse order calculation)
        // To show running balance correctly in descending order lists, 
        // it's easier to calculate total balance first, then subtract/add as we go down, 
        // OR calculate chronological first.
        
        // Let's do chronological for calculation, then reverse for display.
        $chronological = $transactions->sortBy('date');
        $balance = 0;
        
        // We need to create a new collection to store values with balance
        $ledger = collect();

        foreach ($chronological as $tx) {
            if ($tx->type === 'receipt') {
                $balance += $tx->amount;
            } else {
                 // Only deduct if successful or pending? Usually ledger shows all attempts or just success.
                 // Let's assume pending deducts from "Cash In Hand" logic, so we show it.
                 // If status is failed, maybe we shouldn't deduct?
                 // For now, let's treat all deposits as deductions to match CashInHand logic 
                 // (which usually deducts on attempt).
                 if ($tx->status !== 'failed') {
                    $balance -= $tx->amount;
                 }
            }
            $tx->balance = $balance;
            $ledger->push($tx);
        }

        // Sort back to descending for display
        $ledger = $ledger->sortByDesc('date');

        return view('ledger.index', compact('ledger'));
    }
}
