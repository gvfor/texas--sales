<?php

namespace App\Http\Controllers;

use App\Models\Dispute;
use App\Models\Head;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DisputeController extends Controller
{
    public function __construct()
    {
        // Access is controlled by routes/web.php middleware group
    }

    public function index()
    {
        $disputes = Dispute::with('head')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('disputes.index', compact('disputes'));
    }

    public function create(Request $request)
    {
        $serviceType = $request->query('service_type');
        $serviceId   = $request->query('service_id');

        $serviceMap = $this->serviceMap();

        // Pre-load service payable amount if service_type + service_id provided
        $serviceAmount = null;
        $headId        = null;
        if ($serviceType && $serviceId && isset($serviceMap[$serviceType])) {
            $model = $serviceMap[$serviceType]::find($serviceId);
            if ($model) {
                $serviceAmount = $model->payable_amount ?? null;
                $headId        = $model->head_id ?? null;
            }
        }

        // Load all heads for the refund recipient dropdown
        $heads = Head::where('created_by', Auth::id())->active()->get();

        return view('disputes.create', compact('serviceType', 'serviceId', 'serviceMap', 'serviceAmount', 'headId', 'heads'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'service_type'  => 'required|string',
            'service_id'    => 'required|integer',
            'subject'       => 'required|string|max:255',
            'description'   => 'required|string',
            'is_refund'     => 'nullable|boolean',
            'refund_amount' => 'nullable|numeric|min:0.001|required_if:is_refund,1',
            'head_id'       => 'nullable|integer|exists:heads,id',
        ]);

        $serviceMap = $this->serviceMap();

        if (!array_key_exists($request->service_type, $serviceMap)) {
            return back()->withErrors(['service_type' => 'Invalid service type selected.']);
        }

        $modelClass = $serviceMap[$request->service_type];
        $service    = $modelClass::find($request->service_id);

        if (!$service) {
            return back()->withErrors(['service_id' => 'Service ID not found.']);
        }

        $isRefund     = (bool)$request->input('is_refund', false);
        $refundAmount = $isRefund ? (float)$request->refund_amount : null;

        // Guard: refund cannot exceed payable amount
        if ($isRefund && $refundAmount && isset($service->payable_amount)) {
            if ($refundAmount > (float)$service->payable_amount) {
                return back()
                    ->withErrors(['refund_amount' => 'Refund amount cannot exceed the service payable amount of ' . number_format($service->payable_amount, 3) . '.'])
                    ->withInput();
            }
        }

        Dispute::create([
            'user_id'        => Auth::id(),
            'disputable_type'=> $modelClass,
            'disputable_id'  => $request->service_id,
            'subject'        => $request->subject,
            'description'    => $request->description,
            'is_refund'      => $isRefund,
            'refund_amount'  => $refundAmount,
            'head_id'        => $request->head_id ?: ($service->head_id ?? null),
            'status'         => 'open',
        ]);

        return redirect()->route('disputes.index')->with('success', 'Dispute raised successfully.');
    }

    public function show($id)
    {
        $dispute = Dispute::with(['head'])
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('disputes.show', compact('dispute'));
    }

    public function getMyServices(Request $request)
    {
        $type    = $request->query('service_type');
        $userId  = Auth::id();
        $results = [];

        switch ($type) {
            case 'visa':
                $services = \App\Models\SalesVisaApplication::with('head')
                    ->where('user_id', $userId)->latest()->take(30)->get();
                foreach ($services as $s) {
                    $headName = $s->head?->name ?? $s->agent ?? $s->care_of ?? '—';
                    $results[] = [
                        'id'      => $s->id,
                        'text'    => "Visa #{$s->id} – " . ($s->visa_pack_name ?? 'Visa') . " | {$headName}",
                        'amount'  => $s->payable_amount,
                        'head_id' => $s->head_id,
                        'meta'    => [
                            'type'      => 'Visa Application',
                            'icon'      => 'ti-passport',
                            'title'     => "Visa #{$s->id}",
                            'visa_pack' => $s->visa_pack_name ?? 'Visa',
                            'head_name' => $headName,
                            'label1'    => $s->visa_pack_name ?? 'Visa',
                            'label2'    => $headName,
                            'date'      => $s->created_at->format('d M Y'),
                            'payable'   => number_format($s->payable_amount, 3),
                            'balance'   => number_format($s->balance_amount, 3),
                            'status'    => $s->payment_status ?? 'pending',
                        ],
                    ];
                }
                break;

            case 'flight':
                $services = \App\Models\FlightBooking::with('head')
                    ->where('user_id', $userId)->latest()->take(30)->get();
                foreach ($services as $s) {
                    $headName = $s->head?->name ?? $s->care_of ?? $s->agent ?? '—';
                    $route    = ($s->from_location ?? '?') . ' → ' . ($s->to_location ?? '?');
                    $results[] = [
                        'id'      => $s->id,
                        'text'    => "Flight #{$s->id} – {$route} | {$headName}",
                        'amount'  => $s->payable_amount,
                        'head_id' => $s->head_id,
                        'meta'    => [
                            'type'      => 'Flight Booking',
                            'icon'      => 'ti-plane',
                            'title'     => "Flight #{$s->id}",
                            'head_name' => $headName,
                            'label1'    => $route,
                            'label2'    => $headName,
                            'date'      => $s->created_at->format('d M Y'),
                            'payable'   => number_format($s->payable_amount, 3),
                            'balance'   => number_format($s->balance_amount, 3),
                            'status'    => $s->payment_status ?? 'pending',
                        ],
                    ];
                }
                break;

            case 'hotel':
                $services = \App\Models\HotelBooking::with('head')
                    ->where('user_id', $userId)->latest()->take(30)->get();
                foreach ($services as $s) {
                    $headName = $s->head?->name ?? $s->guest_name ?? $s->care_of ?? '—';
                    $details  = $s->country . ($s->days ? " · {$s->days} nights" : '');
                    $results[] = [
                        'id'      => $s->id,
                        'text'    => "Hotel #{$s->id} – {$details} | {$headName}",
                        'amount'  => $s->payable_amount,
                        'head_id' => $s->head_id,
                        'meta'    => [
                            'type'      => 'Hotel Booking',
                            'icon'      => 'ti-building',
                            'title'     => "Hotel #{$s->id}",
                            'head_name' => $headName,
                            'label1'    => $details,
                            'label2'    => $headName,
                            'date'      => $s->check_in_date ? \Carbon\Carbon::parse($s->check_in_date)->format('d M Y') : $s->created_at->format('d M Y'),
                            'payable'   => number_format($s->payable_amount, 3),
                            'balance'   => number_format($s->balance_amount, 3),
                            'status'    => $s->payment_status ?? 'pending',
                        ],
                    ];
                }
                break;

            case 'transportation':
                $services = \App\Models\Transportation::with('head')
                    ->where('created_by', $userId)->latest()->take(30)->get();
                foreach ($services as $s) {
                    $headName = $s->head?->name ?? $s->name ?? $s->care_of ?? '—';
                    $route    = ($s->pickup ?? '?') . ' → ' . ($s->drop ?? '?');
                    $results[] = [
                        'id'      => $s->id,
                        'text'    => "Transport #{$s->id} – {$route} | {$headName}",
                        'amount'  => $s->payable_amount,
                        'head_id' => $s->head_id,
                        'meta'    => [
                            'type'      => 'Transportation',
                            'icon'      => 'ti-car',
                            'title'     => "Transport #{$s->id}",
                            'head_name' => $headName,
                            'label1'    => $route,
                            'label2'    => $headName,
                            'date'      => $s->drop_date ? \Carbon\Carbon::parse($s->drop_date)->format('d M Y') : $s->created_at->format('d M Y'),
                            'payable'   => number_format($s->payable_amount, 3),
                            'balance'   => number_format($s->balance_amount, 3),
                            'status'    => $s->payment_status ?? 'pending',
                        ],
                    ];
                }
                break;

            case 'vfs':
                $services = \App\Models\VfsAppointment::with('head')
                    ->where('created_by', $userId)->latest()->take(30)->get();
                foreach ($services as $s) {
                    $headName = $s->head?->name ?? $s->name ?? '—';
                    $details  = $s->country . ($s->visa_type ? " · {$s->visa_type}" : '');
                    $results[] = [
                        'id'      => $s->id,
                        'text'    => "VFS #{$s->id} – {$details} | {$headName}",
                        'amount'  => $s->payable_amount,
                        'head_id' => $s->head_id,
                        'meta'    => [
                            'type'      => 'VFS Appointment',
                            'icon'      => 'ti-calendar-event',
                            'title'     => "VFS #{$s->id}",
                            'head_name' => $headName,
                            'label1'    => $details,
                            'label2'    => $headName,
                            'date'      => $s->appointment_date ? \Carbon\Carbon::parse($s->appointment_date)->format('d M Y') : $s->created_at->format('d M Y'),
                            'payable'   => number_format($s->payable_amount, 3),
                            'balance'   => number_format($s->balance_amount, 3),
                            'status'    => $s->payment_status ?? 'pending',
                        ],
                    ];
                }
                break;

            case 'holiday':
                $services = \App\Models\HolidayPackage::with('head')
                    ->where('created_by', $userId)->latest()->take(30)->get();
                foreach ($services as $s) {
                    $headName = $s->head?->name ?? $s->passenger_name ?? '—';
                    $details  = $s->country . ($s->days ? " · {$s->days} days" : '');
                    $results[] = [
                        'id'      => $s->id,
                        'text'    => "Holiday #{$s->id} – {$details} | {$headName}",
                        'amount'  => $s->payable_amount,
                        'head_id' => $s->head_id,
                        'meta'    => [
                            'type'      => 'Holiday Package',
                            'icon'      => 'ti-beach',
                            'title'     => "Holiday #{$s->id}",
                            'head_name' => $headName,
                            'label1'    => $details,
                            'label2'    => $headName,
                            'date'      => $s->created_at->format('d M Y'),
                            'payable'   => number_format($s->payable_amount, 3),
                            'balance'   => number_format($s->balance_amount, 3),
                            'status'    => $s->payment_status ?? 'pending',
                        ],
                    ];
                }
                break;

            case 'other':
                $services = \App\Models\OtherService::with('head')
                    ->where('created_by', $userId)->latest()->take(30)->get();
                foreach ($services as $s) {
                    $headName = $s->head?->name ?? $s->name ?? $s->care_of ?? '—';
                    $results[] = [
                        'id'      => $s->id,
                        'text'    => "Service #{$s->id} – " . ($s->service_name ?? '') . " | {$headName}",
                        'amount'  => $s->payable_amount,
                        'head_id' => $s->head_id,
                        'meta'    => [
                            'type'      => 'Other Service',
                            'icon'      => 'ti-tools',
                            'title'     => "Service #{$s->id}",
                            'head_name' => $headName,
                            'label1'    => $s->service_name ?? '—',
                            'label2'    => $headName,
                            'date'      => $s->created_at->format('d M Y'),
                            'payable'   => number_format($s->payable_amount, 3),
                            'balance'   => number_format($s->balance_amount, 3),
                            'status'    => $s->payment_status ?? 'pending',
                        ],
                    ];
                }
                break;
        }

        return response()->json($results);
    }

    // ─── Private helpers ─────────────────────────────────────────────────────

    private function serviceMap(): array
    {
        return [
            'visa'           => 'App\Models\SalesVisaApplication',
            'flight'         => 'App\Models\FlightBooking',
            'holiday'        => 'App\Models\HolidayPackage',
            'vfs'            => 'App\Models\VfsAppointment',
            'hotel'          => 'App\Models\HotelBooking',
            'transportation' => 'App\Models\Transportation',
            'other'          => 'App\Models\OtherService',
        ];
    }
}
