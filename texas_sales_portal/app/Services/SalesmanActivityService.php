<?php

namespace App\Services;

use App\Models\FlightBooking;
use App\Models\HolidayPackage;
use App\Models\HotelBooking;
use App\Models\OtherService;
use App\Models\SalesVisaApplication;
use App\Models\Transportation;
use App\Models\VfsAppointment;
use Carbon\Carbon;

class SalesmanActivityService
{
    /**
     * Aggregate revenue, cost, and profit for all service types for a given user.
     *
     * @param  int         $userId
     * @param  string|null $startDate  ISO date string or null
     * @param  string|null $endDate    ISO date string or null
     * @return array{summary: array, details: array}
     */
    public function getActivity(int $userId, ?string $startDate, ?string $endDate): array
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : null;
        $end   = $endDate   ? Carbon::parse($endDate)->endOfDay()     : null;

        $response = [
            'summary' => ['total_revenue' => 0, 'total_cost' => 0, 'total_profit' => 0],
            'details' => [],
        ];

        $response = $this->aggregateFlights($response,    $userId, $start, $end);
        $response = $this->aggregateHotels($response,     $userId, $start, $end);
        $response = $this->aggregateHolidays($response,   $userId, $start, $end);
        $response = $this->aggregateTransports($response, $userId, $start, $end);
        $response = $this->aggregateVfs($response,        $userId, $start, $end);
        $response = $this->aggregateOthers($response,     $userId, $start, $end);
        $response = $this->aggregateVisas($response,      $userId, $start, $end);

        return $response;
    }

    // -------------------------------------------------------------------------
    // Private aggregators
    // -------------------------------------------------------------------------

    private function aggregateFlights(array $response, int $userId, $start, $end): array
    {
        $query = FlightBooking::with('passengers')->where('user_id', $userId);
        if ($start && $end) {
            $query->whereBetween('created_at', [$start, $end]);
        }
        $flights  = $query->latest()->get();
        $data     = [];

        foreach ($flights as $flight) {
            foreach ($flight->passengers as $passenger) {
                $revenue = $passenger->payable_amount ?? 0;
                $cost    = $passenger->expected_supplier_cost ?? 0;
                $profit  = $passenger->profit ?? ($revenue - $cost);

                $this->addToSummary($response, $revenue, $cost, $profit);
                $headName = $flight->client_type === 'agent' ? $flight->agent : $flight->care_of;

                $data[] = [
                    'type'           => 'Flight',
                    'id'             => $flight->id,
                    'passenger_name' => $passenger->passenger_name,
                    'customer_name'  => $passenger->passenger_name,
                    'supplier'       => $passenger->supplier_name ?: ($passenger->is_inhouse ? 'In House' : '-'),
                    'head_name'      => $headName,
                    'created_at'     => $flight->created_at->toDateTimeString(),
                    'revenue'        => $revenue,
                    'cost'           => $cost,
                    'profit'         => $profit,
                ];
            }
        }
        $response['details']['flights'] = $data;
        return $response;
    }

    private function aggregateHotels(array $response, int $userId, $start, $end): array
    {
        $query = HotelBooking::where('user_id', $userId);
        if ($start && $end) {
            $query->whereBetween('created_at', [$start, $end]);
        }
        $hotels = $query->latest()->get();
        $data   = [];

        foreach ($hotels as $hotel) {
            $revenue  = $hotel->payable_amount ?? 0;
            $cost     = $hotel->expected_supplier_cost ?? 0;
            $profit   = $hotel->profit ?? ($revenue - $cost);
            $headName = $hotel->client_type === 'agent' ? $hotel->agent : $hotel->care_of;

            $this->addToSummary($response, $revenue, $cost, $profit);
            $data[] = [
                'type'          => 'Hotel',
                'id'            => $hotel->id,
                'guest_name'    => $hotel->guest_name,
                'customer_name' => $hotel->guest_name,
                'supplier'      => $hotel->supplier_name ?: ($hotel->is_inhouse ? 'In House' : '-'),
                'head_name'     => $headName,
                'created_at'    => $hotel->created_at->toDateTimeString(),
                'revenue'       => $revenue,
                'cost'          => $cost,
                'profit'        => $profit,
            ];
        }
        $response['details']['hotels'] = $data;
        return $response;
    }

    private function aggregateHolidays(array $response, int $userId, $start, $end): array
    {
        $query = HolidayPackage::with('head')->where('created_by', $userId);
        if ($start && $end) {
            $query->whereBetween('created_at', [$start, $end]);
        }
        $holidays = $query->latest()->get();
        $data     = [];

        foreach ($holidays as $holiday) {
            $revenue  = $holiday->payable_amount ?? 0;
            $cost     = $holiday->expected_supplier_cost ?? 0;
            $profit   = $holiday->profit ?? ($revenue - $cost);
            $headName = $holiday->client_type === 'agent'
                ? $holiday->agent
                : ($holiday->head ? $holiday->head->name : '');

            $this->addToSummary($response, $revenue, $cost, $profit);
            $data[] = [
                'type'           => 'Holiday Package',
                'id'             => $holiday->id,
                'passenger_name' => $holiday->passenger_name,
                'customer_name'  => $holiday->passenger_name,
                'supplier'       => $holiday->supplier_name ?: ($holiday->is_inhouse ? 'In House' : '-'),
                'head_name'      => $headName,
                'created_at'     => $holiday->created_at->toDateTimeString(),
                'revenue'        => $revenue,
                'cost'           => $cost,
                'profit'         => $profit,
            ];
        }
        $response['details']['holiday_packages'] = $data;
        return $response;
    }

    private function aggregateTransports(array $response, int $userId, $start, $end): array
    {
        $query = Transportation::where('created_by', $userId);
        if ($start && $end) {
            $query->whereBetween('created_at', [$start, $end]);
        }
        $transports = $query->latest()->get();
        $data       = [];

        foreach ($transports as $transport) {
            $revenue  = $transport->payable_amount ?? 0;
            $cost     = $transport->expected_supplier_cost ?? 0;
            $profit   = $transport->profit ?? ($revenue - $cost);
            $headName = $transport->client_type === 'agent' ? $transport->agent : $transport->care_of;

            $this->addToSummary($response, $revenue, $cost, $profit);
            $data[] = [
                'type'          => 'Transportation',
                'id'            => $transport->id,
                'name'          => $transport->name,
                'customer_name' => $transport->name,
                'supplier'      => $transport->supplier_name ?: ($transport->is_inhouse ? 'In House' : '-'),
                'head_name'     => $headName,
                'created_at'    => $transport->created_at->toDateTimeString(),
                'revenue'       => $revenue,
                'cost'          => $cost,
                'profit'        => $profit,
            ];
        }
        $response['details']['transportations'] = $data;
        return $response;
    }

    private function aggregateVfs(array $response, int $userId, $start, $end): array
    {
        $query = VfsAppointment::with('head')->where('created_by', $userId);
        if ($start && $end) {
            $query->whereBetween('created_at', [$start, $end]);
        }
        $vfsApps = $query->latest()->get();
        $data    = [];

        foreach ($vfsApps as $vfs) {
            $revenue  = $vfs->payable_amount ?? 0;
            $cost     = $vfs->expected_supplier_cost ?? 0;
            $profit   = $vfs->profit ?? ($revenue - $cost);
            $headName = $vfs->client_type === 'agent'
                ? $vfs->agent
                : ($vfs->head ? $vfs->head->name : '');

            $this->addToSummary($response, $revenue, $cost, $profit);
            $data[] = [
                'type'          => 'VFS Appointment',
                'id'            => $vfs->id,
                'name'          => $vfs->name,
                'customer_name' => $vfs->name,
                'supplier'      => $vfs->supplier_name ?: ($vfs->is_inhouse ? 'In House' : '-'),
                'head_name'     => $headName,
                'created_at'    => $vfs->created_at->toDateTimeString(),
                'revenue'       => $revenue,
                'cost'          => $cost,
                'profit'        => $profit,
            ];
        }
        $response['details']['vfs_appointments'] = $data;
        return $response;
    }

    private function aggregateOthers(array $response, int $userId, $start, $end): array
    {
        $query = OtherService::where('created_by', $userId);
        if ($start && $end) {
            $query->whereBetween('created_at', [$start, $end]);
        }
        $others = $query->latest()->get();
        $data   = [];

        foreach ($others as $other) {
            $revenue  = $other->payable_amount ?? 0;
            $cost     = $other->expected_supplier_cost ?? 0;
            $profit   = $other->profit ?? ($revenue - $cost);
            $headName = $other->client_type === 'agent' ? $other->agent : $other->care_of;

            $this->addToSummary($response, $revenue, $cost, $profit);
            $data[] = [
                'type'         => 'Other Service',
                'id'           => $other->id,
                'name'         => $other->name,
                'customer_name'=> $other->name,
                'supplier'     => $other->supplier_name ?: ($other->is_inhouse ? 'In House' : '-'),
                'head_name'    => $headName,
                'service_name' => $other->service_name,
                'created_at'   => $other->created_at->toDateTimeString(),
                'revenue'      => $revenue,
                'cost'         => $cost,
                'profit'       => $profit,
            ];
        }
        $response['details']['other_services'] = $data;
        return $response;
    }

    private function aggregateVisas(array $response, int $userId, $start, $end): array
    {
        $query = SalesVisaApplication::with('applicants')->where('user_id', $userId);
        if ($start && $end) {
            $query->whereBetween('created_at', [$start, $end]);
        }
        $visas = $query->latest()->get();
        $data  = [];

        foreach ($visas as $visa) {
            foreach ($visa->applicants as $applicant) {
                $revenue  = $applicant->payable_amount ?? 0;
                $cost     = $applicant->expected_supplier_cost ?? 0;
                $profit   = $applicant->profit ?? ($revenue - $cost);
                $headName = $visa->client_type === 'agent' ? $visa->agent : $applicant->care_of;

                $this->addToSummary($response, $revenue, $cost, $profit);
                $data[] = [
                    'type'           => 'Sales Visa',
                    'application_id' => $visa->id,
                    'applicant_id'   => $applicant->id,
                    'name'           => $applicant->f_name . ' ' . $applicant->l_name,
                    'customer_name'  => $applicant->f_name . ' ' . $applicant->l_name,
                    'supplier'       => $applicant->supplier_name ?: ($applicant->is_inhouse ? 'In House' : '-'),
                    'head_name'      => $headName,
                    'created_at'     => $visa->created_at->toDateTimeString(),
                    'revenue'        => $revenue,
                    'cost'           => $cost,
                    'profit'         => $profit,
                ];
            }
        }
        $response['details']['sales_visas'] = $data;
        return $response;
    }

    /**
     * Add revenue/cost/profit to the summary totals (passed by reference via array).
     */
    private function addToSummary(array &$response, float $revenue, float $cost, float $profit): void
    {
        $response['summary']['total_revenue'] += $revenue;
        $response['summary']['total_cost']    += $cost;
        $response['summary']['total_profit']  += $profit;
    }
}
