<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

use App\Http\Controllers\Api\SalesmanActivityApiController;

// Salesman Activity API Route (moved to protected group)
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Protected API Routes - require X-OPS-KEY header
Route::middleware('validate.apikey')->group(function () {
    
    // Sales Visa API Routes
    Route::prefix('sales-visa')->group(function () {
        Route::get('/applications', [App\Http\Controllers\Api\SalesVisaApiController::class, 'index']);
        Route::get('/applications/{id}', [App\Http\Controllers\Api\SalesVisaApiController::class, 'show']);
        Route::post('/applications/{id}/processing-status', [App\Http\Controllers\Api\SalesVisaApiController::class, 'updateProcessingStatus']);
        Route::post('/applications/{id}/payment-status', [App\Http\Controllers\Api\SalesVisaApiController::class, 'updatePaymentStatus']);
        Route::post('/applications/{id}/status', [App\Http\Controllers\Api\SalesVisaApiController::class, 'updateProcessingStatus']); // Alias/Fallback
        
        // Payment Verification Routes
        Route::get('/pending-payments', [App\Http\Controllers\Api\SalesVisaApiController::class, 'getPendingPayments']);
        Route::post('/applicants/{id}/verify-payment', [App\Http\Controllers\Api\SalesVisaApiController::class, 'verifyPayment']);
        
        // Visa Processing Routes
        Route::post('/applicants/{id}/update-visa-id', [App\Http\Controllers\Api\SalesVisaApiController::class, 'updateVisaAppId']);
        Route::post('/applicants/{id}/edit-visa-id', [App\Http\Controllers\Api\SalesVisaApiController::class, 'editVisaAppId']);
        Route::post('/applications/{id}/approve', [App\Http\Controllers\Api\SalesVisaApiController::class, 'approveApplication']);
        Route::post('/applications/{id}/reject', [App\Http\Controllers\Api\SalesVisaApiController::class, 'rejectApplication']);
    });

    // VFS Appointments API Routes
    Route::prefix('vfs-appointments')->group(function () {
        Route::get('/', [App\Http\Controllers\Api\VfsAppointmentApiController::class, 'index']);
        Route::get('/pending', [App\Http\Controllers\Api\VfsAppointmentApiController::class, 'getPending']);
        Route::get('/{id}', [App\Http\Controllers\Api\VfsAppointmentApiController::class, 'show']);
        Route::post('/{id}/processing-status', [App\Http\Controllers\Api\VfsAppointmentApiController::class, 'updateProcessingStatus']);
        Route::post('/{id}/payment-status', [App\Http\Controllers\Api\VfsAppointmentApiController::class, 'updatePaymentStatus']);
        Route::post('/{id}/status', [App\Http\Controllers\Api\VfsAppointmentApiController::class, 'updateProcessingStatus']); // Alias/Fallback
        Route::post('/{id}/update', [App\Http\Controllers\Api\VfsAppointmentApiController::class, 'updateAppointment']);
        Route::post('/{id}/process', [App\Http\Controllers\Api\VfsAppointmentApiController::class, 'process']);
        Route::post('/{id}/update-vfs-id', [App\Http\Controllers\Api\VfsAppointmentApiController::class, 'updateVfsId']);
    });

    // Holiday Packages API Routes
    Route::prefix('holiday-packages')->group(function () {
        Route::get('/', [App\Http\Controllers\Api\HolidayPackageApiController::class, 'index']);
        Route::get('/pending', [App\Http\Controllers\Api\HolidayPackageApiController::class, 'getPending']);
        Route::get('/{id}', [App\Http\Controllers\Api\HolidayPackageApiController::class, 'show']);
        Route::post('/{id}/processing-status', [App\Http\Controllers\Api\HolidayPackageApiController::class, 'updateProcessingStatus']);
        Route::post('/{id}/payment-status', [App\Http\Controllers\Api\HolidayPackageApiController::class, 'updatePaymentStatus']);
        Route::post('/{id}/status', [App\Http\Controllers\Api\HolidayPackageApiController::class, 'updateProcessingStatus']); // Alias/Fallback
        Route::post('/{id}/process', [App\Http\Controllers\Api\HolidayPackageApiController::class, 'process']);
        Route::post('/{id}/update-holiday-id', [App\Http\Controllers\Api\HolidayPackageApiController::class, 'updateHolidayId']);
        Route::post('/{id}/documents', [App\Http\Controllers\Api\HolidayPackageApiController::class, 'uploadDocuments']);
    });

    // Flight Bookings API Routes
    Route::prefix('flight-bookings')->group(function () {
        Route::get('/', [App\Http\Controllers\Api\FlightBookingApiController::class, 'index']);
        Route::get('/pending', [App\Http\Controllers\Api\FlightBookingApiController::class, 'getPending']);
        Route::get('/{id}', [App\Http\Controllers\Api\FlightBookingApiController::class, 'show']);
        Route::post('/{id}/processing-status', [App\Http\Controllers\Api\FlightBookingApiController::class, 'updateProcessingStatus']);
        Route::post('/{id}/payment-status', [App\Http\Controllers\Api\FlightBookingApiController::class, 'updatePaymentStatus']);
        Route::post('/{id}/status', [App\Http\Controllers\Api\FlightBookingApiController::class, 'updateProcessingStatus']); // Alias/Fallback
    });

    // Hotel Bookings API Routes
    Route::prefix('hotel-bookings')->group(function () {
        Route::get('/', [App\Http\Controllers\Api\HotelBookingApiController::class, 'index']);
        Route::get('/pending', [App\Http\Controllers\Api\HotelBookingApiController::class, 'getPending']);
        Route::get('/{id}', [App\Http\Controllers\Api\HotelBookingApiController::class, 'show']);
        Route::post('/{id}/processing-status', [App\Http\Controllers\Api\HotelBookingApiController::class, 'updateProcessingStatus']);
        Route::post('/{id}/payment-status', [App\Http\Controllers\Api\HotelBookingApiController::class, 'updatePaymentStatus']);
        Route::post('/{id}/status', [App\Http\Controllers\Api\HotelBookingApiController::class, 'updateProcessingStatus']); // Alias/Fallback
    });

    // Transportation API Routes
    Route::prefix('transportations')->group(function () {
        Route::get('/', [App\Http\Controllers\Api\TransportationApiController::class, 'index']);
        Route::get('/pending', [App\Http\Controllers\Api\TransportationApiController::class, 'getPending']);
        Route::get('/{id}', [App\Http\Controllers\Api\TransportationApiController::class, 'show']);
        Route::post('/{id}/processing-status', [App\Http\Controllers\Api\TransportationApiController::class, 'updateProcessingStatus']);
        Route::post('/{id}/payment-status', [App\Http\Controllers\Api\TransportationApiController::class, 'updatePaymentStatus']);
        Route::post('/{id}/status', [App\Http\Controllers\Api\TransportationApiController::class, 'updateProcessingStatus']); // Alias/Fallback
    });

    // Other Services API Routes
    Route::prefix('other-services')->group(function () {
        Route::get('/', [App\Http\Controllers\Api\OtherServiceApiController::class, 'index']);
        Route::get('/pending', [App\Http\Controllers\Api\OtherServiceApiController::class, 'getPending']);
        Route::get('/{id}', [App\Http\Controllers\Api\OtherServiceApiController::class, 'show']);
        Route::post('/{id}/processing-status', [App\Http\Controllers\Api\OtherServiceApiController::class, 'updateProcessingStatus']);
        Route::post('/{id}/payment-status', [App\Http\Controllers\Api\OtherServiceApiController::class, 'updatePaymentStatus']);
        Route::post('/{id}/status', [App\Http\Controllers\Api\OtherServiceApiController::class, 'updateProcessingStatus']); // Alias/Fallback
    });

    // Visa Countries and Packs API (for dropdowns)
    Route::get('/visa-countries', [App\Http\Controllers\Api\SalesVisaApiController::class, 'getVisaCountries']);
    Route::get('/visa-packs/{countryId}', [App\Http\Controllers\Api\SalesVisaApiController::class, 'getVisaPacks']);
    
    // Users/Salesmen API Routes
    Route::get('/salesman-activity', [App\Http\Controllers\Api\SalesmanActivityApiController::class, 'index']);
    Route::prefix('users')->group(function () {
        Route::get('/', [App\Http\Controllers\Api\UserApiController::class, 'index']);
        Route::get('/{id}', [App\Http\Controllers\Api\UserApiController::class, 'show']);
        Route::post('/{id}/incentive', [App\Http\Controllers\Api\UserApiController::class, 'updateIncentive']);
        Route::post('/{id}/set-profit-target', [App\Http\Controllers\Api\UserApiController::class, 'setProfitTarget']);
        Route::post('/{id}/reset-stats', [App\Http\Controllers\Api\UserApiController::class, 'resetStats']);
        Route::get('/{id}/history', [App\Http\Controllers\Api\UserApiController::class, 'getHistory']);
        Route::post('/{id}/salary-config', [App\Http\Controllers\Api\UserApiController::class, 'updateSalaryConfig']);
    });

    // Heads API Route
    Route::get('/heads', [App\Http\Controllers\Api\HeadApiController::class, 'index']);
    Route::get('/heads/summary', [App\Http\Controllers\Api\HeadApiController::class, 'summary']);
    Route::get('/heads/{id}', [App\Http\Controllers\Api\HeadApiController::class, 'show']);
    Route::post('/heads/{id}/credit-wallet', [App\Http\Controllers\Api\HeadApiController::class, 'creditWallet']);
    Route::post('/heads/{id}/debit-wallet', [App\Http\Controllers\Api\HeadApiController::class, 'debitWallet']);


    // Cash In Hand API Routes
    Route::get('/cash-in-hand/{userId}', [App\Http\Controllers\Api\PublicApiController::class, 'getCashInHand']);
    Route::get('/cash-in-hand', [App\Http\Controllers\Api\PublicApiController::class, 'getAllCashInHand']);

    // Operations / Government Payments Feed API Routes
    Route::get('/operations/pending-govt-fees', [App\Http\Controllers\Api\PublicApiController::class, 'getPendingGovtFees']);
    Route::post('/operations/govt-fees/{type}/{id}/acknowledge', [App\Http\Controllers\Api\PublicApiController::class, 'acknowledgeGovtFee']);

    // Receipts API Routes
    Route::prefix('receipts')->group(function () {
        Route::get('/', [App\Http\Controllers\Api\ReceiptApiController::class, 'index']);
        Route::get('/pending', [App\Http\Controllers\Api\ReceiptApiController::class, 'getPending']);
        Route::get('/by-receipt-id/{receiptId}', [App\Http\Controllers\Api\ReceiptApiController::class, 'findByReceiptId']);
        Route::get('/{id}', [App\Http\Controllers\Api\ReceiptApiController::class, 'show']);
        Route::post('/{id}/status', [App\Http\Controllers\Api\ReceiptApiController::class, 'updateStatus']);
    });

    // Disputes (Chargebacks) API Routes
    Route::prefix('disputes')->group(function () {
        Route::get('/', [App\Http\Controllers\Api\DisputeApiController::class, 'index']);
        Route::get('/{id}', [App\Http\Controllers\Api\DisputeApiController::class, 'show']);
        Route::post('/{id}/resolve', [App\Http\Controllers\Api\DisputeApiController::class, 'resolve']);
    });
    
    // In-House Cost Sync API
    Route::post('/services/sync-actual-cost', [App\Http\Controllers\Api\InHouseCostSyncController::class, 'syncCost']);
    
});

// Staff Sync Endpoint (called by Operations Portal when staff is created/updated)
// Uses X-SYNC-KEY header for authentication
Route::post('/sync-staff', [App\Http\Controllers\Api\StaffSyncController::class, 'sync']);