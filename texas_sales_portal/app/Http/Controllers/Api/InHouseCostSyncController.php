<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SalesVisaApplication;
use App\Models\FlightBooking;
use App\Models\HotelBooking;
use App\Models\Transportation;
use App\Models\OtherService;
use App\Models\VfsAppointment;
use App\Models\HolidayPackage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InHouseCostSyncController extends Controller
{
    /**
     * Sync actual cost and update salesman profit for in-house services.
     */
    public function syncCost(Request $request)
    {
        $request->validate([
            'service_type'  => 'required|string',
            'service_id'    => 'required',
            'actual_cost'   => 'required|numeric',
            'sales_returns' => 'nullable|numeric',
        ]);

        $type = $request->service_type;
        $id = $request->service_id;
        $actualCost = (float)$request->actual_cost;
        $salesReturns = (float)($request->sales_returns ?? 0);

        return DB::transaction(function () use ($type, $id, $actualCost, $salesReturns) {
            $totalAdjustment = 0;
            $userId = null;
            $updated = false;

            switch ($type) {
                case 'visa_application':
                    $app = SalesVisaApplication::with('applicants')->find($id);
                    if ($app) {
                        $userId = $app->user_id;
                        $inHouseApplicants = $app->applicants()->where('is_inhouse', 1)->get();
                        if ($inHouseApplicants->count() > 0) {
                            // Divide actual cost and sales returns among in-house applicants
                            $costPerApplicant = $actualCost / $inHouseApplicants->count();
                            $returnPerApplicant = $salesReturns / $inHouseApplicants->count();
                            foreach ($inHouseApplicants as $applicant) {
                                $oldProfit = (float)$applicant->profit;
                                $applicant->expected_supplier_cost = $costPerApplicant;
                                $applicant->profit = max(0, ((float)$applicant->payable_amount - $returnPerApplicant) - $costPerApplicant);
                                $applicant->save();
                                $totalAdjustment += ((float)$applicant->profit - $oldProfit);
                            }
                            $updated = true;
                        }
                    }
                    break;

                case 'flight_booking':
                    $booking = FlightBooking::with('passengers')->find($id);
                    if ($booking) {
                        $userId = $booking->user_id;
                        $inHousePassengers = $booking->passengers()->where('is_inhouse', 1)->get();
                        if ($inHousePassengers->count() > 0) {
                            $costPerPassenger = $actualCost / $inHousePassengers->count();
                            $returnPerPassenger = $salesReturns / $inHousePassengers->count();
                            foreach ($inHousePassengers as $passenger) {
                                $oldProfit = (float)$passenger->profit;
                                $passenger->expected_supplier_cost = $costPerPassenger;
                                $passenger->profit = max(0, ((float)$passenger->payable_amount - $returnPerPassenger) - $costPerPassenger);
                                $passenger->save();
                                $totalAdjustment += ((float)$passenger->profit - $oldProfit);
                            }
                            $updated = true;
                        }
                    }
                    break;

                case 'hotel_booking':
                    $record = HotelBooking::find($id);
                    if ($record && $record->is_inhouse) {
                        $userId = $record->user_id;
                        $oldProfit = (float)$record->profit;
                        $record->expected_supplier_cost = $actualCost;
                        $record->profit = max(0, ((float)$record->payable_amount - $salesReturns) - $actualCost);
                        $record->save();
                        $totalAdjustment = (float)$record->profit - $oldProfit;
                        $updated = true;
                    }
                    break;

                case 'transportation':
                case 'other_service':
                case 'vfs_appointment':
                case 'holiday_package':
                    $modelMap = [
                        'transportation'  => Transportation::class,
                        'other_service'   => OtherService::class,
                        'vfs_appointment' => VfsAppointment::class,
                        'holiday_package' => HolidayPackage::class,
                    ];
                    $modelClass = $modelMap[$type];
                    $record = $modelClass::find($id);
                    
                    // Note: created_by is used in these models instead of user_id based on previous research
                    if ($record && $record->is_inhouse) {
                        $userId = $record->created_by ?? $record->user_id;
                        $oldProfit = (float)$record->profit;
                        $record->expected_supplier_cost = $actualCost;
                        $record->profit = max(0, ((float)($record->amount ?? $record->payable_amount) - $salesReturns) - $actualCost);
                        $record->save();
                        $totalAdjustment = (float)$record->profit - $oldProfit;
                        $updated = true;
                    }
                    break;
            }

            if ($updated && $userId && $totalAdjustment != 0) {
                $user = User::find($userId);
                if ($user) {
                    // Update user stats
                    $user->profit_generated += $totalAdjustment;
                    $user->profit_target -= $totalAdjustment;
                    $user->save();
                }
            }

            if ($updated) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Cost synced and profit adjusted',
                    'adjustment' => $totalAdjustment
                ]);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'No in-house record found to sync'
            ], 404);
        });
    }
}
