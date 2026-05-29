<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HeadController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\VfsAppointmentController;
use App\Http\Controllers\HolidayPackageController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});

// Authentication routes (login, register, etc.)
Auth::routes();

// Protected routes (wrapped in auth middleware)
Route::middleware(['auth'])->group(function () {
Route::get('/home', [HomeController::class, 'index'])->name('home');

// *** FIXED: Changed from HomeController::dashboard to DashboardController::index ***
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

// Heads Routes
Route::get('/heads', [HeadController::class, 'index'])->name('heads');
Route::post('/heads/store', [HeadController::class, 'store'])->name('heads.store');
Route::get('/heads/{id}/edit', [HeadController::class, 'edit'])->name('heads.edit');
Route::put('/heads/{id}', [HeadController::class, 'update'])->name('heads.update');
Route::delete('/heads/{id}', [HeadController::class, 'destroy'])->name('heads.destroy');
Route::get('/heads/{id}/info', [HeadController::class, 'getHeadInfo'])->name('heads.info');
Route::get('/agents/{id}/info', [HeadController::class, 'getAgentInfo'])->name('agents.info');
Route::get('/suppliers/{id}/info', [HeadController::class, 'getSupplierInfo'])->name('suppliers.info');
Route::get('/heads/{id}', [HeadController::class, 'show'])->name('heads.show');

// Receipts Routes
Route::get('/receipts', [HomeController::class, 'receipts'])->name('receipts');
Route::get('/create-receipt', [HomeController::class, 'createreceipt'])->name('createreceipt');
Route::post('/receipts/store', [ReceiptController::class, 'store'])->name('receipts.store');
Route::get('/receipts/{id}/edit', [ReceiptController::class, 'edit'])->name('receipts.edit');
Route::put('/receipts/{id}', [ReceiptController::class, 'update'])->name('receipts.update');
Route::get('/heads/{headId}/services/{service}/bookings', [ReceiptController::class, 'getBookingOptions'])->name('receipts.booking-options');

Route::get('/ledger', [App\Http\Controllers\LedgerController::class, 'index'])->name('ledger.index');

Route::put('/receipts/{id}/status', [ReceiptController::class, 'updateStatus'])->name('receipts.update-status');

// Profile Routes
Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
Route::put('/profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');

// Notifications Route
Route::get('/notifications/{id}/mark-as-read', [HomeController::class, 'markNotificationAsRead'])->name('notifications.markAsRead');

// Dispute Routes
Route::get('/disputes/get-services', [App\Http\Controllers\DisputeController::class, 'getMyServices'])->name('disputes.get_services');
Route::get('/disputes', [App\Http\Controllers\DisputeController::class, 'index'])->name('disputes.index');
Route::get('/disputes/create', [App\Http\Controllers\DisputeController::class, 'create'])->name('disputes.create');
Route::post('/disputes', [App\Http\Controllers\DisputeController::class, 'store'])->name('disputes.store');
Route::get('/disputes/{id}', [App\Http\Controllers\DisputeController::class, 'show'])->name('disputes.show');
Route::get('/chargeback', [App\Http\Controllers\DisputeController::class, 'index']); // Alias for menu link

// Service Pages Routes
// Route::get('/flight-bookings', [HomeController::class, 'flightbookings'])->name('flightbookings');
Route::resource('flight-bookings', App\Http\Controllers\FlightBookingController::class);
Route::get('/visa-applications', [HomeController::class, 'visaapplications'])->name('visaapplications');

// VFS Appointments Routes
Route::get('/vfs-appointments', [VfsAppointmentController::class, 'index'])->name('vfsappointments');
Route::get('/vfs-appointments/create', [VfsAppointmentController::class, 'create'])->name('vfsappointments.create');
Route::post('/vfs-appointments', [VfsAppointmentController::class, 'store'])->name('vfsappointments.store');

// Holiday Packages Routes
Route::get('/holiday-packages', [HolidayPackageController::class, 'index'])->name('holidaypackages');
Route::get('/holiday-packages/create', [HolidayPackageController::class, 'create'])->name('holidaypackages.create');
Route::post('/holiday-packages', [HolidayPackageController::class, 'store'])->name('holidaypackages.store');
Route::get('/holiday-packages/{id}', [HolidayPackageController::class, 'show'])->name('holidaypackages.show');

// VFS Appointments Show Route (Grouped for clarity, though defined above in file structure, adding here for consistency or moving)
Route::get('/vfs-appointments/{id}', [VfsAppointmentController::class, 'show'])->name('vfsappointments.show');
Route::resource('hotel-bookings', App\Http\Controllers\HotelBookingController::class);
Route::resource('transportations', App\Http\Controllers\TransportationController::class)->except(['destroy']);
Route::resource('other-services', App\Http\Controllers\OtherServiceController::class)->except(['destroy']);

// Visa Applications Routes
Route::get('/visa-applications', [App\Http\Controllers\VisaApplicationController::class, 'index'])->name('visa-applications.index');
Route::get('/visa-applications/create', [App\Http\Controllers\VisaApplicationController::class, 'create'])->name('visa-applications.create');
Route::post('/visa-applications', [App\Http\Controllers\VisaApplicationController::class, 'store'])->name('visa-applications.store');
Route::get('/visa-applications/{id}', [App\Http\Controllers\VisaApplicationController::class, 'show'])->name('visa-applications.show');
Route::get('/visa-applications/get-packs/{country_id}', [App\Http\Controllers\VisaApplicationController::class, 'getPacks'])->name('visa-applications.get-packs');

// Dashboard API Routes
Route::prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('/today-stats', [DashboardController::class, 'getTodayStats'])->name('today-stats');
    Route::get('/monthly-stats', [DashboardController::class, 'getMonthlyStats'])->name('monthly-stats');
    Route::get('/revenue-chart', [DashboardController::class, 'getRevenueChartData'])->name('revenue-chart');
    Route::get('/service-distribution', [DashboardController::class, 'getServiceDistribution'])->name('service-distribution');
    Route::get('/payment-breakdown', [DashboardController::class, 'getPaymentModeBreakdown'])->name('payment-breakdown');
    Route::get('/top-customers', [DashboardController::class, 'getTopCustomers'])->name('top-customers');
    Route::get('/export-pdf', [DashboardController::class, 'exportPDF'])->name('export-pdf');
    Route::get('/export-excel', [DashboardController::class, 'exportExcel'])->name('export-excel');
});

});

// Portal Integration Routes