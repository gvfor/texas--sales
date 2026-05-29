<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Head;
use App\Models\HeadLedger;
use App\Models\FlightBooking;
use App\Models\HotelBooking;
use App\Models\Transportation;
use App\Models\SalesVisaApplication;
use App\Models\HolidayPackage;
use App\Models\VfsAppointment;
use App\Models\OtherService;
use App\Models\Receipt;
use Illuminate\Support\Facades\DB;

class InitHeadLedger extends Command
{
    protected $signature = 'heads:init-ledger';
    protected $description = 'Initialize the head ledger system from existing bookings and receipts';

    public function handle()
    {
        $this->info('Starting Head Ledger Initialization...');

        // Truncate ledger outside transaction as it causes implicit commit in MySQL
        $this->info('Clearing old ledger data...');
        HeadLedger::truncate();

        DB::transaction(function () {
            // 2. Reset Head balances
            $this->info('Resetting head balances...');
            Head::query()->update(['balance_amount' => 0]);

            $heads = Head::all()->keyBy('name');

            // 3. Process Service Bookings (Debits and Advance Credits)
            $this->processService(FlightBooking::class, 'Flight', 'care_of', 'payable_amount', 'advance_paid_amount', $heads);
            $this->processService(HotelBooking::class, 'Hotel', 'care_of', 'payable_amount', 'advance_paid_amount', $heads);
            $this->processService(Transportation::class, 'Transportation', 'care_of', 'payable_amount', 'advance_paid_amount', $heads);
            $this->processService(SalesVisaApplication::class, 'Visa', 'agent', 'payable_amount', 'advance_paid_amount', $heads);
            $this->processService(HolidayPackage::class, 'Holiday', 'agent', 'payable_amount', 'advance_paid_amount', $heads);
            $this->processService(VfsAppointment::class, 'VFS', 'agent', 'payable_amount', 'advance_paid_amount', $heads);
            $this->processService(OtherService::class, 'Other', 'agent', 'payable_amount', 'advance_paid_amount', $heads);

            // 4. Process Receipts (Credits)
            $this->processReceipts($heads);
        });

        // Final verification: Ensure balance_amount in heads matches SUM(debit - credit) in ledgers
        $this->info('Performing final balance synchronization...');
        foreach (Head::all() as $head) {
            $ledgerBalance = HeadLedger::where('head_id', $head->id)->sum(DB::raw('debit - credit'));
            $head->update(['balance_amount' => $ledgerBalance]);
        }

        $this->info('Head Ledger Initialization Completed Successfully!');
    }

    private function processService($modelClass, $type, $nameField, $amountField, $paidAmountField, $heads)
    {
        $this->info("Processing $type bookings...");
        $records = $modelClass::all();

        foreach ($records as $record) {
            $headId = $record->head_id;

            // If head_id is missing, try to match by name
            if (!$headId && $record->$nameField) {
                $name = trim($record->$nameField);
                if (isset($heads[$name])) {
                    $headId = $heads[$name]->id;
                    $record->update(['head_id' => $headId]);
                }
            }

            if ($headId) {
                $totalPayable = (float)$record->$amountField;
                $advancePaid = (float)$record->$paidAmountField;

                if ($totalPayable > 0) {
                    // 1. Record the Debit (Total Booking Value)
                    HeadLedger::create([
                        'head_id' => $headId,
                        'service_type' => $type,
                        'service_id' => $record->id,
                        'debit' => $totalPayable,
                        'credit' => 0,
                        'description' => "$type Booking: " . ($record->booking_ref ?? $record->id),
                        'created_at' => $record->created_at,
                    ]);
                }

                if ($advancePaid > 0) {
                    // 2. Record the Credit (Advance Payment at booking time)
                    HeadLedger::create([
                        'head_id' => $headId,
                        'service_type' => $type,
                        'service_id' => $record->id,
                        'debit' => 0,
                        'credit' => $advancePaid,
                        'description' => "Advance Paid for $type: " . ($record->booking_ref ?? $record->id),
                        'created_at' => $record->created_at,
                    ]);
                }
            }
        }
    }

    private function processReceipts($heads)
    {
        $this->info("Processing Receipts...");
        $receipts = Receipt::where('status', 'success')->get();

        foreach ($receipts as $receipt) {
            $headId = $receipt->head_id;

            // If head_id is missing, try to match by agent_name
            if (!$headId && $receipt->agent_name) {
                $name = trim($receipt->agent_name);
                if (isset($heads[$name])) {
                    $headId = $heads[$name]->id;
                    $receipt->update(['head_id' => $headId]);
                }
            }

            if ($headId && $receipt->amount > 0) {
                HeadLedger::create([
                    'head_id' => $headId,
                    'service_type' => 'Receipt',
                    'service_id' => $receipt->id,
                    'debit' => 0,
                    'credit' => $receipt->amount,
                    'description' => "Payment Receipt: " . $receipt->receipt_id,
                    'created_at' => $receipt->created_at,
                ]);

                // Update head balance
                $head = Head::find($headId);
                $head->balance_amount -= $receipt->amount;
                $head->save();
            }
        }
    }
}
