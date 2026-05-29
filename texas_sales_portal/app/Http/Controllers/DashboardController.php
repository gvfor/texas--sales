<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Head;
use App\Models\Receipt;
use Illuminate\Support\Facades\DB;

use App\Models\FlightBooking;
use App\Models\VisaApplication;
use App\Models\HolidayPackage;
use App\Models\VfsAppointment;
use App\Models\HotelBooking;
use App\Models\Transportation;
use App\Models\OtherService;

class DashboardController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        // Access is now controlled by routes/web.php middleware group
    }

    /**
     * Show the dashboard page with dynamic statistics.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $userId = auth()->id();
        
        // Get statistics
        $statistics = $this->getStatistics($userId);
        
        // Get recent data
        $recentReceipts = $this->getRecentReceipts($userId);
        $recentHeads = $this->getRecentHeads($userId);
        
        // Get receipt status breakdown
        $receiptsByStatus = $this->getReceiptsByStatus($userId);
        
        // Get service breakdown
        $serviceBreakdown = $this->getServiceBreakdown($userId);

        return view('dashboard', array_merge(
            $statistics,
            [
                'recentReceipts' => $recentReceipts,
                'recentHeads' => $recentHeads,
                'receiptsByStatus' => $receiptsByStatus,
                'serviceBreakdown' => $serviceBreakdown
            ]
        ));
    }

    /**
     * Get dashboard statistics
     *
     * @param int $userId
     * @return array
     */
    private function getStatistics($userId)
    {
        return [
            'totalHeads' => Head::where('created_by', $userId)->where('type', 'customer')->count(),
            'totalReceipts' => Receipt::where('created_by', $userId)->count(),
            'totalRevenue' => $this->calculateTotalSales($userId), // Updated to show Total Sales
            'totalReceiptsAmount' => Receipt::where('created_by', $userId)->sum('amount'), // Kept as specific metric
            'creditToCollect' => Head::where('created_by', $userId)
                ->select(DB::raw('SUM(CASE WHEN (IFNULL(wallet, 0) - IFNULL(balance_amount, 0)) < 0 THEN (IFNULL(balance_amount, 0) - IFNULL(wallet, 0)) ELSE 0 END) as total_debt'))
                ->value('total_debt') ?? 0,
            'activeHeads' => Head::where('created_by', $userId)
                ->where('status', 'active')
                ->where('type', 'customer')
                ->count(),
            'inactiveHeads' => Head::where('created_by', $userId)
                ->where('status', 'inactive')
                ->where('type', 'customer')
                ->count(),
            'pendingReceipts' => Receipt::where('created_by', $userId)
                ->where('status', 'pending')
                ->count(),
            'successReceipts' => Receipt::where('created_by', $userId)
                ->where('status', 'success')
                ->count(),
            'collectionReceipts' => Receipt::where('created_by', $userId)
                ->where('status', 'collection')
                ->count(),
            'collectedReceipts' => Receipt::where('created_by', $userId)
                ->where('status', 'collected')
                ->count(),
            
            // Service Counts
            'flightCount' => FlightBooking::where('user_id', $userId)->count(),
            'visaCount' => \App\Models\SalesVisaApplication::where('user_id', $userId)->count(),
            'hotelCount' => HotelBooking::where('user_id', $userId)->count(),
            'transportCount' => Transportation::where('created_by', $userId)->count(),
            'holidayCount' => HolidayPackage::where('created_by', $userId)->count(),
            'vfsCount' => VfsAppointment::where('created_by', $userId)->count(),
            'otherCount' => OtherService::where('created_by', $userId)->count(),
        ];
    }

    /**
     * Calculate total sales from all services
     *
     * @param int $userId
     * @return float
     */
    private function calculateTotalSales($userId)
    {
        $sales = 0;

        // Flights
        $sales += DB::table('flight_passengers')
            ->join('flight_bookings', 'flight_passengers.flight_booking_id', '=', 'flight_bookings.id')
            ->where('flight_bookings.user_id', $userId)
            ->sum('flight_passengers.payable_amount');

        // Visas
        $sales += DB::table('sales_visa_applicants')
            ->join('sales_visa_applications', 'sales_visa_applicants.sales_visa_application_id', '=', 'sales_visa_applications.id')
            ->where('sales_visa_applications.user_id', $userId)
            ->sum('sales_visa_applicants.payable_amount');

        // Hotels
        $sales += DB::table('hotel_bookings')->where('user_id', $userId)->sum('payable_amount');

        // Transportations
        $sales += DB::table('transportations')->where('created_by', $userId)->sum('payable_amount');

        // Holidays
        $sales += DB::table('holiday_packages')->where('created_by', $userId)->sum('payable_amount');

        // VFS
        $sales += DB::table('vfs_appointments')->where('created_by', $userId)->sum('payable_amount');

        // Others
        $sales += DB::table('other_services')->where('created_by', $userId)->sum('payable_amount');

        return $sales;
    }

    /**
     * Get recent receipts
     *
     * @param int $userId
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    private function getRecentReceipts($userId, $limit = 5)
    {
        return Receipt::with('head')
            ->where('created_by', $userId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get recent heads
     *
     * @param int $userId
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    private function getRecentHeads($userId, $limit = 5)
    {
        return Head::where('created_by', $userId)
            ->where('type', 'customer')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get receipts grouped by status
     *
     * @param int $userId
     * @return \Illuminate\Support\Collection
     */
    private function getReceiptsByStatus($userId)
    {
        return Receipt::where('created_by', $userId)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->pluck('count', 'status');
    }

    /**
     * Get receipts grouped by service type
     *
     * @param int $userId
     * @return \Illuminate\Support\Collection
     */
    private function getServiceBreakdown($userId)
    {
        return Receipt::where('created_by', $userId)
            ->select('service', DB::raw('count(*) as count'), DB::raw('sum(amount) as total'))
            ->groupBy('service')
            ->orderBy('total', 'desc')
            ->limit(5)
            ->get();
    }

    /**
     * Get today's statistics
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getTodayStats()
    {
        $userId = auth()->id();
        
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        $stats = [
            'todayHeads' => Head::where('created_by', $userId)
                ->where('type', 'customer')
                ->whereBetween('created_at', [$todayStart, $todayEnd])
                ->count(),
            'todayReceipts' => Receipt::where('created_by', $userId)
                ->whereBetween('created_at', [$todayStart, $todayEnd])
                ->count(),
            'todayRevenue' => Receipt::where('created_by', $userId)
                ->whereBetween('created_at', [$todayStart, $todayEnd])
                ->sum('amount'),
        ];

        return response()->json($stats);
    }

    /**
     * Get monthly statistics
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getMonthlyStats()
    {
        $userId = auth()->id();
        
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $stats = [
            'monthlyHeads' => Head::where('created_by', $userId)
                ->where('type', 'customer')
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->count(),
            'monthlyReceipts' => Receipt::where('created_by', $userId)
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->count(),
            'monthlyRevenue' => Receipt::where('created_by', $userId)
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->sum('amount'),
        ];

        return response()->json($stats);
    }

    /**
     * Get revenue chart data for last 7 days
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRevenueChartData()
    {
        $userId = auth()->id();
        
        $data = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $dayStart = $date->copy()->startOfDay();
            $dayEnd = $date->copy()->endOfDay();
            
            $revenue = Receipt::where('created_by', $userId)
                ->whereBetween('created_at', [$dayStart, $dayEnd])
                ->sum('amount');
            
            $data[] = [
                'date' => $date->format('M d'),
                'revenue' => (float) $revenue
            ];
        }

        return response()->json($data);
    }

    /**
     * Get service distribution for chart
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getServiceDistribution()
    {
        $userId = auth()->id();
        
        $services = Receipt::where('created_by', $userId)
            ->select('service', DB::raw('count(*) as count'))
            ->groupBy('service')
            ->get()
            ->map(function ($item) {
                return [
                    'name' => $item->service,
                    'value' => $item->count
                ];
            });

        return response()->json($services);
    }

    /**
     * Get payment mode breakdown
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPaymentModeBreakdown()
    {
        $userId = auth()->id();
        
        $breakdown = Receipt::where('created_by', $userId)
            ->select('payment_mode', DB::raw('count(*) as count'), DB::raw('sum(amount) as total'))
            ->groupBy('payment_mode')
            ->get()
            ->map(function ($item) {
                return [
                    'mode' => ucfirst($item->payment_mode),
                    'count' => $item->count,
                    'total' => (float) $item->total
                ];
            });

        return response()->json($breakdown);
    }

    /**
     * Get top customers by revenue
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getTopCustomers()
    {
        $userId = auth()->id();
        
        $topCustomers = Receipt::where('receipts.created_by', $userId)
            ->join('heads', 'receipts.head_id', '=', 'heads.id')
            ->select('heads.id', 'heads.name', 'heads.user_id', DB::raw('sum(receipts.amount) as total_spent'), DB::raw('count(receipts.id) as receipt_count'))
            ->groupBy('heads.id', 'heads.name', 'heads.user_id')
            ->orderBy('total_spent', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'user_id' => $item->user_id,
                    'total_spent' => (float) $item->total_spent,
                    'receipt_count' => $item->receipt_count
                ];
            });

        return response()->json($topCustomers);
    }

    /**
     * Export dashboard data as PDF
     *
     * @return \Illuminate\Http\Response
     */
    public function exportPDF()
    {
        // Implementation for PDF export
        // You can use packages like laravel-dompdf or laravel-snappy
        // This is a placeholder for future implementation
        
        return response()->json([
            'message' => 'PDF export feature coming soon'
        ]);
    }

    /**
     * Export dashboard data as Excel
     *
     * @return \Illuminate\Http\Response
     */
    public function exportExcel()
    {
        // Implementation for Excel export
        // You can use packages like maatwebsite/excel
        // This is a placeholder for future implementation
        
        return response()->json([
            'message' => 'Excel export feature coming soon'
        ]);
    }
}