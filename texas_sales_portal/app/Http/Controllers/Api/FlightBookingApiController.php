<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FlightBookingApiQueryService;
use Illuminate\Http\Request;

class FlightBookingApiController extends Controller
{
    protected $service;

    public function __construct(FlightBookingApiQueryService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $bookings = $this->service->list($request->only('user_id', 'status', 'ids'));

        return response()->json(['status' => 'success', 'data' => $bookings]);
    }

    public function show($id)
    {
        $booking = $this->service->find($id);

        if (!$booking) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $booking]);
    }


    public function updatePaymentStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string|in:pending,success,failed,cancelled,collection,collected,paid',
            'cost'   => 'nullable|numeric',
        ]);

        $booking = $this->service->updatePaymentStatus(
            $id,
            $request->status,
            $request->payment_reference,
            $request->has('cost') ? (float) $request->cost : null
        );

        if (!$booking) {
            return response()->json(['status' => 'error', 'message' => 'Not Found'], 404);
        }

        return response()->json(['status' => 'success', 'message' => 'Payment status updated successfully', 'data' => $booking]);
    }

    public function getPending(Request $request)
    {
        $bookings = $this->service->listPending($request->only('user_id'));

        return response()->json(['status' => 'success', 'data' => $bookings]);
    }
}
