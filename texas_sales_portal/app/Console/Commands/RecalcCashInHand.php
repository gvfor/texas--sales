<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Receipt;
use App\Models\CashInHand;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class RecalcCashInHand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'recalc:cash-in-hand {--dry-run : Only show what would be changed}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalculate Cash-In-Hand for all salesmen based on Receipts and Deposits';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $salesmen = User::whereIn('user_type', ['Salesman', 'Sales'])->get();

        $this->info("Recalculating Cash-In-Hand for {$salesmen->count()} salesmen..." . ($dryRun ? ' [DRY RUN]' : ''));
        
        // Note: We can accurately calculate the INCOMING cash from Receipts.
        // However, OUTGOING cash (Deposits) is sent to an external API.
        // If we don't not store deposits locally, we cannot verify the outgoing amount purely from local DB.
        // BUT, looking at CompanyAccountController, it seems we ONLY log to external API. 
        // We do NOT store a local 'Deposit' model.
        // This means we CANNOT accurately reconstruct the cash-in-hand from history if we don't have local deposit records.
        
        // CRITICAL CHECK: Do we have ANY local record of deposits?
        // grep search earlier showed no "Deposit" model.
        // The implementation plan mentioned this risk.
        // IF we cannot track deposits, we cannot FULLY recalculate.
        // HOWEVER, we can at least verify the 'Receipts' part. but that's half the equation.
        
        // STRATEGY: 
        // We can't query the external API for past deposits efficiently or reliably for this purpose without an endpoint.
        // So this command is strictly speaking IMPOSSIBLE to make 100% accurate without local deposit history.
        // BUT, the user asked for a robust WAY.
        
        // RECOMMENDATION (Self-Correction):
        // I should probably add a local 'Deposit' model to track these, OR
        // I will just rely on the current CashInHand value and only fix obvious 'Receipt' discrepancies if I could diff them.
        // Actually, without deposit history, 'recalculating' from scratch is dangerous because it would wipe out all deposit decrements.
        // So, this command should probably just be a 'Sanity Check' or I need to implement local Deposit logging first.
        
        // Let's implement a 'Verification' mode that just sums up Receipts and compares with current CashInHand + (some unknown deposit amount).
        // OR better: I will just warn the user about this.
        
        // For now, I will implement the command to ONLY recalculate based on Receipts, BUT NOT SAVE unless I'm sure.
        // Actually, if I can't know the deposits, I can't recalculate the final total.
        
        // Revised Strategy for this Command:
        // Since we can't fully recalc, I will make this command a utility to help the user DEBUG by showing:
        // Total Cash Receipts for User X: $A
        // Current CashInHand for User X: $B
        // Implied Deposits (A - B): $C
        
        // This gives visibility.
        
        foreach ($salesmen as $user) {
            $totalCashReceipts = Receipt::where('created_by', $user->id)
                ->where('payment_mode', 'cash')
                ->sum('amount');
            
            $currentCashHand = CashInHand::where('user_id', $user->id)->value('amount') ?? 0;
            
            $impliedDeposits = $totalCashReceipts - $currentCashHand;
            
            $this->line("User: {$user->name} (ID: {$user->id})");
            $this->line("  Total Cash Receipts: " . number_format($totalCashReceipts, 3));
            $this->line("  Current Cash-In-Hand: " . number_format($currentCashHand, 3));
            $this->line("  Implied Total Deposits: " . number_format($impliedDeposits, 3));
            $this->newLine();
        }

        $this->warn("NOTE: Because Deposits are not stored locally, we cannot fully verify the 'Implied Total Deposits' figure.");
        $this->warn("To make this fully robust, we should introduce a local 'Deposit' model to track outgoing cash.");
        
        return 0;
    }
}
