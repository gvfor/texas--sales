<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CashInHandService;

class PublicApiController extends Controller
{
    protected $service;

    public function __construct(CashInHandService $service)
    {
        $this->service = $service;
    }

    public function getCashInHand($userId)
    {
        $data = $this->service->getForUser($userId);

        if (!$data) {
            return response()->json(['status' => 'error', 'message' => 'User not found'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $data]);
    }

    public function getAllCashInHand()
    {
        return response()->json(['status' => 'success', 'data' => $this->service->getAll()]);
    }

    public function getPendingGovtFees()
    {
        try {
            $visaFees = \DB::table('sales_visa_govt_fees')
                ->join('sales_visa_applicants', 'sales_visa_govt_fees.sales_visa_applicant_id', '=', 'sales_visa_applicants.id')
                ->where('sales_visa_govt_fees.is_acknowledged', 0)
                ->select([
                    'sales_visa_govt_fees.id',
                    'sales_visa_govt_fees.amount',
                    'sales_visa_govt_fees.transaction_no',
                    'sales_visa_govt_fees.payment_proof',
                    'sales_visa_govt_fees.govt_fee_description',
                    'sales_visa_govt_fees.created_at',
                    \DB::raw("CONCAT(sales_visa_applicants.f_name, ' ', COALESCE(sales_visa_applicants.l_name, '')) as passenger_name"),
                    'sales_visa_applicants.sales_visa_application_id as parent_id',
                    'sales_visa_applicants.visa_app_id as app_id',
                    \DB::raw("'visa' as service_type"),
                    \DB::raw("'Sales Visa Application' as service_label")
                ])
                ->get();

            $holidayFees = \DB::table('holiday_package_govt_fees')
                ->join('holiday_packages', 'holiday_package_govt_fees.holiday_package_id', '=', 'holiday_packages.id')
                ->where('holiday_package_govt_fees.is_acknowledged', 0)
                ->select([
                    'holiday_package_govt_fees.id',
                    'holiday_package_govt_fees.amount',
                    'holiday_package_govt_fees.transaction_no',
                    'holiday_package_govt_fees.payment_proof',
                    'holiday_package_govt_fees.govt_fee_description',
                    'holiday_package_govt_fees.created_at',
                    'holiday_packages.passenger_name as passenger_name',
                    'holiday_packages.id as parent_id',
                    'holiday_packages.holiday_app_id as app_id',
                    \DB::raw("'holiday' as service_type"),
                    \DB::raw("'Holiday Package' as service_label")
                ])
                ->get();

            $vfsFees = \DB::table('vfs_appointment_govt_fees')
                ->join('vfs_appointments', 'vfs_appointment_govt_fees.vfs_appointment_id', '=', 'vfs_appointments.id')
                ->where('vfs_appointment_govt_fees.is_acknowledged', 0)
                ->select([
                    'vfs_appointment_govt_fees.id',
                    'vfs_appointment_govt_fees.amount',
                    'vfs_appointment_govt_fees.transaction_no',
                    'vfs_appointment_govt_fees.payment_proof',
                    'vfs_appointment_govt_fees.govt_fee_description',
                    'vfs_appointment_govt_fees.created_at',
                    'vfs_appointments.name as passenger_name',
                    'vfs_appointments.id as parent_id',
                    'vfs_appointments.vfs_app_id as app_id',
                    \DB::raw("'vfs' as service_type"),
                    \DB::raw("'VFS Appointment' as service_label")
                ])
                ->get();

            $fees = $visaFees->merge($holidayFees)->merge($vfsFees)->sortByDesc('created_at')->values();

            return response()->json(['status' => 'success', 'data' => $fees]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function acknowledgeGovtFee($type, $id)
    {
        try {
            $table = '';
            if ($type === 'visa') {
                $table = 'sales_visa_govt_fees';
            } elseif ($type === 'holiday') {
                $table = 'holiday_package_govt_fees';
            } elseif ($type === 'vfs') {
                $table = 'vfs_appointment_govt_fees';
            } else {
                return response()->json(['status' => 'error', 'message' => 'Invalid service type'], 400);
            }

            $updated = \DB::table($table)->where('id', $id)->update(['is_acknowledged' => 1]);

            if ($updated) {
                return response()->json(['status' => 'success', 'message' => 'Fee acknowledged successfully']);
            }

            return response()->json(['status' => 'error', 'message' => 'Fee not found or already acknowledged'], 404);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}
