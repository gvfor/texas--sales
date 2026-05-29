<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Head;
use App\Models\Receipt;
use App\Services\BookingPaymentService;

class HomeController extends Controller
{
    /**
     * @var BookingPaymentService
     */
    protected $paymentService;

    /**
     * Create a new controller instance.
     *
     * @param BookingPaymentService $paymentService
     */
    public function __construct(BookingPaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        return view('home');
    }

    /**
     * Show heads page with dynamic data from database
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function heads(Request $request)
    {
        $search = $request->get('search');
        
        $heads = Head::where('created_by', auth()->id())
            ->when($search, function ($query, $search) {
                return $query->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('user_id', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('mobile_no', 'like', "%{$search}%");
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // Get all nationalities for dropdown
        $nationalities = $this->getNationalities();

        return view('heads.index', compact('heads', 'nationalities', 'search'));
    }

    /**
     * Show receipts page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function receipts(Request $request)
    {
        $search = $request->get('search');
        
        $receipts = Receipt::with('head')
            ->where('created_by', auth()->id())
            ->when($search, function ($query, $search) {
                return $query->where('receipt_id', 'like', "%{$search}%")
                            ->orWhere('narration', 'like', "%{$search}%")
                            ->orWhere('service', 'like', "%{$search}%")
                            ->orWhereHas('head', function ($q) use ($search) {
                                $q->where('first_name', 'like', "%{$search}%")
                                  ->orWhere('last_name', 'like', "%{$search}%");
                            });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('receipts.index', compact('receipts', 'search'));
    }

    /**
     * Show create receipt page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function createreceipt(Request $request)
    {
        $heads = Head::where('created_by', auth()->id())
            ->where('status', 'active')
            ->where('type', 'customer')
            ->orderBy('first_name')
            ->get();
        
        $accountsService = app(\App\Services\AccountsApiService::class);
        $banks = $accountsService->getBanks();
        $agents = $accountsService->getAgents(auth()->id());

        $services = $this->getReceiptServices();

        $outstandingBalance = 0;
        $preselectedClientType = request('client_type', 'customer'); // 'customer' or 'agent'
        $preselectedAgentName  = request('agent_name') ? urldecode(request('agent_name')) : null;

        if ($request->head_id && $request->service) {
            $head = Head::find($request->head_id);
            if ($head) {
                try {
                    // If a specific booking_id is provided, calculate outstanding for just that booking
                    if ($request->booking_id) {
                        $booking = $this->findBookingByServiceAndId($request->service, $request->booking_id);
                        if ($booking) {
                            $outstandingBalance = $this->paymentService->calculateBookingOutstanding($booking, $request->service);
                        }
                    } else {
                        $outstandingBalance = $this->paymentService->calculateTotalOutstanding($request->service, $head->id);
                    }
                } catch (\Exception $e) {
                    // Ignore error if service is invalid or calculation fails
                }
            }
        } elseif ($preselectedClientType === 'agent' && $request->service && $request->booking_id) {
            // For agent bookings, get outstanding balance directly from the booking
            try {
                $booking = $this->findBookingByServiceAndId($request->service, $request->booking_id);
                if ($booking) {
                    $outstandingBalance = $this->paymentService->calculateBookingOutstanding($booking, $request->service);
                }
            } catch (\Exception $e) {
                // Ignore
            }
        }
        
        // Fallback: If agent_name is missing but we have agent_id or booking_id, resolve the name
        if ($preselectedClientType === 'agent' && empty($preselectedAgentName)) {
            if ($request->agent_id) {
                $agent = $accountsService->getAgentById($request->agent_id);
                $preselectedAgentName = $agent['name'] ?? null;
            } elseif ($request->booking_id && $request->service) {
                $booking = $this->findBookingByServiceAndId($request->service, $request->booking_id);
                if ($booking) {
                    $preselectedAgentName = $booking->agent ?? null;
                    if (empty($preselectedAgentName) && !empty($booking->agent_id)) {
                        $agent = $accountsService->getAgentById($booking->agent_id);
                        $preselectedAgentName = $agent['name'] ?? null;
                    }
                }
            }
        }

        return view('receipts.create', compact(
            'heads', 'services', 'outstandingBalance', 'banks', 'agents',
            'preselectedClientType', 'preselectedAgentName'
        ));
    }

    /**
     * Find a specific booking by service type and ID
     */
    private function findBookingByServiceAndId($service, $bookingId)
    {
        switch ($service) {
            case 'flights':
                return \App\Models\FlightBooking::with('passengers')->find($bookingId);
            case 'hotels':
                return \App\Models\HotelBooking::find($bookingId);
            case 'visas':
                return \App\Models\SalesVisaApplicant::find($bookingId);
            case 'holidays':
                return \App\Models\HolidayPackage::find($bookingId);
            case 'vfs':
                return \App\Models\VfsAppointment::find($bookingId);
            case 'transportations':
                return \App\Models\Transportation::find($bookingId);
            case 'others':
                return \App\Models\OtherService::find($bookingId);
            default:
                return null;
        }
    }

    /**
     * Get receipt services list
     *
     * @return array
     */
    private function getReceiptServices()
    {
        return [
            'wallet_deposit' => 'Wallet Deposit',
            'flights' => 'Flights',
            'visas' => 'Visas',
            'vfs' => 'VFS Appointments',
            'holidays' => 'Holiday Packages',
            'hotels' => 'Hotels',
            'transportations' => 'Transportations',
            'others' => 'Other Services'
        ];
    }

    /**
     * Show flight bookings page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function flightbookings()
    {
        return view('flightbookings');
    }

    /**
     * Show visa applications page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function visaapplications()
    {
        return view('visaapplications');
    }

    /**
     * Show holiday packages page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function holidaypackages()
    {
        return view('holidaypackages');
    }

    /**
     * Show VFS appointments page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function vfsappointments()
    {
        return view('vfsappointments');
    }

    /**
     * Show hotel bookings page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function hotelbookings()
    {
        return view('hotelbookings');
    }

    /**
     * Show transportations page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function transporations()
    {
        return view('transporations');
    }

    /**
     * Show other services page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function otherservices()
    {
        return view('otherservices');
    }

    /**
     * Show add hotel booking page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function addhotelbooking()
    {
        return view('addhotelbooking');
    }

    /**
     * Get list of nationalities for dropdown
     *
     * @return array
     */
    private function getNationalities()
    {
        return [
            'Bahraini',
            'Indian',
            'Pakistani',
            'Bangladeshi',
            'Filipino',
            'Egyptian',
            'Jordanian',
            'Lebanese',
            'Nepalese',
            'Sri Lankan',
            'American',
            'British',
            'Canadian',
            'Australian',
            'Saudi',
            'Emirati',
            'Kuwaiti',
            'Omani',
            'Qatari',
            'Other'
        ];
    }

    /**
     * Mark a notification as read and redirect back
     */
    public function markNotificationAsRead($id)
    {
        $notification = auth()->user()->notifications()->find($id);
        if ($notification) {
            $notification->markAsRead();
        }
        return back();
    }
}