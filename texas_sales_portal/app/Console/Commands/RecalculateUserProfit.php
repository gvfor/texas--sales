<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\FlightBooking;
use App\Models\HotelBooking;
use App\Models\SalesVisaApplicant;
use App\Models\Transportation;
use App\Models\OtherService;
use App\Models\HolidayPackage;
use App\Models\VfsAppointment;
use Illuminate\Support\Facades\DB;

class RecalculateUserProfit extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'recalculate:profit';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalculate profit_generated for all users based on historical records';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Starting Profit Recalculation...');

        $users = User::all();

        foreach ($users as $user) {
            $this->info("Processing User: {$user->name} (ID: {$user->id})");

            $totalProfit = 0;

            // 1. Flight Bookings (Passengers)
            // Filter by bookings created by user, map to passengers
            // FlightBooking doesn't handle profit, Passengers do.
            // FlightBooking -> user_id
            $flightProfit = DB::table('flight_passengers')
                ->join('flight_bookings', 'flight_passengers.flight_booking_id', '=', 'flight_bookings.id')
                ->where('flight_bookings.user_id', $user->id)
                ->where('flight_passengers.is_inhouse', 0) // Only external suppliers generate profit for salesman?
                // Wait, existing check was `if (!$isInHouse)`.
                ->sum('flight_passengers.profit');
            
            $totalProfit += $flightProfit;
            $this->line("  - Flights: $flightProfit");

            // 2. Hotel Bookings
            $hotelProfit = HotelBooking::where('user_id', $user->id)
                ->where('is_inhouse', 0)
                ->sum('profit');
            $totalProfit += $hotelProfit;
            $this->line("  - Hotels: $hotelProfit");

            // 3. Visa Applications
            // Application -> User. Applicants -> Profit.
            $visaProfit = DB::table('sales_visa_applicants')
                ->join('sales_visa_applications', 'sales_visa_applicants.sales_visa_application_id', '=', 'sales_visa_applications.id')
                ->where('sales_visa_applications.user_id', $user->id)
                ->where('sales_visa_applicants.is_inhouse', 0)
                ->sum('sales_visa_applicants.profit');
            $totalProfit += $visaProfit;
            $this->line("  - Visas: $visaProfit");

            // 4. Transportation
            $transportProfit = Transportation::where('created_by', $user->id)
                ->where('is_inhouse', 0)
                ->sum('profit');
            $totalProfit += $transportProfit;
            $this->line("  - Transport: $transportProfit");

            // 5. Other Services
            $otherProfit = OtherService::where('created_by', $user->id)
                ->where('is_inhouse', 0)
                ->sum('profit');
            $totalProfit += $otherProfit;
            $this->line("  - Other: $otherProfit");

            // 6. Holiday Packages
            $holidayProfit = HolidayPackage::where('created_by', $user->id)
                ->where('is_inhouse', 0)
                ->sum('profit');
            $totalProfit += $holidayProfit;
            $this->line("  - Holiday: $holidayProfit");

            // 7. VFS Appointments
            $vfsProfit = VfsAppointment::where('created_by', $user->id)
                ->where('is_inhouse', 0)
                ->sum('profit');
            $totalProfit += $vfsProfit;
            $this->line("  - VFS: $vfsProfit");

            $currentProfit = $user->profit_generated;
            $difference = $totalProfit - $currentProfit;

            $this->info("  Total Calculated: $totalProfit | Current: $currentProfit | Diff: $difference");

            if ($difference != 0) {
                DB::transaction(function () use ($user, $totalProfit, $difference) {
                    // Update profit_generated to match calculation
                    $user->profit_generated = $totalProfit;
                    
                    // Update profit_target
                    // If difference is Positive (we found MORE profit), we should REDUCE the target further.
                    // If difference is Negative (profit was overstated), we might INCREASE the target.
                    if ($user->profit_target !== null) {
                         $user->profit_target -= $difference;
                    }

                    $user->save();
                });
                $this->info("  [UPDATED] User record updated.");
            } else {
                $this->info("  [OK] No changes needed.");
            }
            $this->newLine();
        }

        $this->info('Recalculation Completed.');
        return 0;
    }
}
