<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\UserApiService;
use Illuminate\Http\Request;

class UserApiController extends Controller
{
    protected $service;

    public function __construct(UserApiService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $users = $this->service->list($request->only('user_type', 'search'));

        return response()->json(['status' => 'success', 'data' => $users, 'count' => $users->count()]);
    }

    public function show($id)
    {
        $user = $this->service->find($id);

        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'User not found'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $user]);
    }

    public function updateIncentive(Request $request, $id)
    {
        $request->validate(['amount' => 'required|numeric']);

        try {
            $user = $this->service->addIncentive($id, $request->amount);
            return response()->json(['status' => 'success', 'message' => 'Incentive updated successfully', 'data' => $user]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 404);
        }
    }

    public function setProfitTarget(Request $request, $id)
    {
        $request->validate(['amount' => 'required|numeric|min:0']);

        try {
            $user = $this->service->setProfitTarget($id, $request->amount);
            return response()->json(['status' => 'success', 'message' => 'Profit target updated successfully', 'data' => $user]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 404);
        }
    }

    public function resetStats(Request $request, $id)
    {
        try {
            $user = $this->service->resetStats($id);
            return response()->json(['status' => 'success', 'message' => 'Stats reset and archived successfully', 'data' => $user]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 404);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Could not reset stats: ' . $e->getMessage()], 500);
        }
    }

    public function getHistory($id)
    {
        try {
            $history = $this->service->getHistory($id);
            return response()->json(['status' => 'success', 'data' => $history]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 404);
        }
    }

    public function updateSalaryConfig(Request $request, $id)
    {
        $request->validate([
            'basic_salary'        => 'required|numeric|min:0',
            'housing_allowance'   => 'nullable|numeric|min:0',
            'transport_allowance' => 'nullable|numeric|min:0',
        ]);

        $user = \App\Models\User::find($id);
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'User not found'], 404);
        }

        \Illuminate\Support\Facades\DB::table('users')->where('id', $id)->update([
            'basic_salary'        => $request->basic_salary,
            'housing_allowance'   => $request->housing_allowance ?? 0,
            'transport_allowance' => $request->transport_allowance ?? 0,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Salary configuration updated successfully',
            'data'    => $user->refresh(),
        ]);
    }
}
