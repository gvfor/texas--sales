<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SalesmanActivityService;
use Illuminate\Http\Request;

class SalesmanActivityApiController extends Controller
{
    /**
     * @var SalesmanActivityService
     */
    protected $activityService;

    public function __construct(SalesmanActivityService $activityService)
    {
        $this->activityService = $activityService;
    }

    /**
     * Get Salesman Activity, Revenue, and Profit.
     */
    public function index(Request $request)
    {
        $request->validate([
            'user_id'    => 'required|exists:users,id',
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date',
        ]);

        $data = $this->activityService->getActivity(
            $request->user_id,
            $request->start_date,
            $request->end_date
        );

        return response()->json(['status' => 'success', 'data' => $data]);
    }
}
