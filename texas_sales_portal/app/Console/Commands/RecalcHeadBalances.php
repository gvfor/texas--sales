<?php

namespace App\Console\Commands;

use App\Models\Head;
use Illuminate\Console\Command;

class RecalcHeadBalances extends Command
{
    protected $signature = 'heads:recalc-balances {--dry-run : Show changes without applying them}';
    protected $description = 'Recalculate all head balances from actual booking data (amount - paid_amount) minus settled receipts';

    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $heads = Head::all();

        $this->info("Recalculating balances for {$heads->count()} heads..." . ($dryRun ? ' [DRY RUN]' : ''));
        $this->newLine();

        $updated = 0;

        foreach ($heads as $head) {
            // Flights: sum outstanding balance_amount directly (maintained by BookingPaymentService)
            $flightDue = \App\Models\FlightBooking::where('care_of', $head->name)
                ->where('user_id', $head->created_by)
                ->sum('balance_amount');

            // Hotels: sum outstanding balance_amount directly
            $hotelDue = \App\Models\HotelBooking::where('care_of', $head->name)
                ->where('user_id', $head->created_by)
                ->sum('balance_amount');

            // Transportations: sum outstanding balance_amount directly
            $transportDue = \App\Models\Transportation::where('care_of', $head->name)
                ->where('created_by', $head->created_by)
                ->sum('balance_amount');

            // ── Visas (uses unpaid_amount column) ──
            $visaDue = \App\Models\SalesVisaApplicant::where('care_of', $head->name)
                ->whereHas('application', function($q) use ($head) {
                    $q->where('user_id', $head->created_by);
                })
                ->get()
                ->reduce(function ($carry, $b) {
                    return $carry + max(0, (float)$b->balance_amount);
                }, 0);

            // Holidays: sum outstanding balance_amount directly
            $holidayDue = \App\Models\HolidayPackage::where('head_id', $head->id)
                ->sum('balance_amount');

            // VFS Appointments: sum outstanding balance_amount directly
            $vfsDue = \App\Models\VfsAppointment::where('head_id', $head->id)
                ->sum('balance_amount');

            // Other Services: sum outstanding balance_amount directly
            $otherDue = \App\Models\OtherService::where('care_of', $head->name)
                ->where('created_by', $head->created_by)
                ->sum('balance_amount');

            // ── Receipts (settlements) ──
            $totalSettled = \App\Models\Receipt::where('head_id', $head->id)->sum('amount');

            // New balance = total due across all services - settled receipts
            $totalDue = $flightDue + $hotelDue + $transportDue + $visaDue + $holidayDue + $vfsDue + $otherDue;
            $newBalance = max(0, $totalDue - $totalSettled);
            $oldBalance = (float) $head->balance;
            $diff = $newBalance - $oldBalance;

            if (abs($diff) > 0.001) {
                $diffSign = $diff > 0 ? '+' : '';
                $this->line(
                    "  <comment>{$head->name}</comment> (ID:{$head->id}): " .
                    "<fg=red>" . number_format($oldBalance, 3) . "</> → " .
                    "<fg=green>" . number_format($newBalance, 3) . "</> " .
                    "(<fg=yellow>{$diffSign}" . number_format($diff, 3) . "</>)"
                );
                $this->line(
                    "    Flights: " . number_format($flightDue, 3) .
                    " | Hotels: " . number_format($hotelDue, 3) .
                    " | Transport: " . number_format($transportDue, 3) .
                    " | Visas: " . number_format($visaDue, 3)
                );
                $this->line(
                    "    Holidays: " . number_format($holidayDue, 3) .
                    " | VFS: " . number_format($vfsDue, 3) .
                    " | Others: " . number_format($otherDue, 3) .
                    " | Settled: -" . number_format($totalSettled, 3)
                );

                if (!$dryRun) {
                    $head->update(['balance' => $newBalance]);
                }
                $updated++;
            }
        }

        $this->newLine();
        if ($updated === 0) {
            $this->info('All head balances are already correct. No changes needed.');
        } else {
            $this->info("{$updated} head(s) " . ($dryRun ? 'would be updated.' : 'updated successfully.'));
        }

        return 0;
    }
}
