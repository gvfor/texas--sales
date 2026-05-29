<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Services\AccountsApiService;

class ProfileController extends Controller
{
    protected $accountsApi;

    public function __construct(AccountsApiService $accountsApi)
    {
        $this->accountsApi = $accountsApi;
    }

    public function edit()
    {
        $user = Auth::user();

        // Fetch payroll records from Accounts Portal (graceful fallback on failure)
        $payrollData = $this->accountsApi->getStaffPayroll($user->id);

        // Group records by "YYYY-MM" for the history table
        $payrollRecords = collect($payrollData['records'] ?? []);
        $payrollHistory = $payrollRecords->groupBy(function ($r) {
            return $r['year'] . '-' . str_pad($r['month'], 2, '0', STR_PAD_LEFT);
        })->sortKeysDesc();

        // Monthly archive from local DB
        $monthlyArchive = $user->monthlyRecords()->orderBy('year', 'desc')->orderBy('created_at', 'desc')->get();

        $salaryBalance      = $payrollData['salary_balance']      ?? 0;
        $outstandingAdvance = $payrollData['outstanding_advance'] ?? 0;

        // Find the latest month that has an incentive payout (debit)
        $latestIncentive = $payrollRecords->where('type', 'incentive')
                                          ->where('direction', 'debit')
                                          ->first();

        $paidIncentiveAmount = 0;
        $paidIncentiveMonth  = null;

        if ($latestIncentive) {
            $m = $latestIncentive['month'];
            $y = $latestIncentive['year'];
            
            $paidIncentiveAmount = $payrollRecords->where('type', 'incentive')
                                                  ->where('direction', 'debit')
                                                  ->where('month', $m)
                                                  ->where('year', $y)
                                                  ->sum('amount');
                                                  
            $paidIncentiveMonth = \Carbon\Carbon::createFromDate($y, $m, 1)->format('F');
        }

        return view('profile.edit', compact(
            'user',
            'payrollHistory',
            'monthlyArchive',
            'salaryBalance',
            'outstandingAdvance',
            'paidIncentiveAmount',
            'paidIncentiveMonth'
        ));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name'             => 'required|string|max:255',
            'avatar'           => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'current_password' => 'nullable|string',
            'password'         => 'nullable|string|min:8|confirmed',
        ]);

        $user->name = $request->name;

        // Password Update Logic
        if ($request->filled('password')) {
            if (!$request->filled('current_password')) {
                return back()->withErrors(['current_password' => 'Current password is required to set a new password.']);
            }

            if (!Hash::check($request->current_password, $user->password)) {
                return back()->withErrors(['current_password' => 'The provided password does not match your current password.']);
            }

            $user->password = Hash::make($request->password);
            $passwordChanged = true;
        } else {
            $passwordChanged = false;
        }

        if ($request->hasFile('avatar')) {
            // Delete old avatar if exists
            if ($user->avatar) {
                Storage::delete('public/avatars/' . $user->avatar);
            }

            $avatarName = $user->id . '_avatar' . time() . '.' . $request->avatar->extension();
            $request->avatar->storeAs('public/avatars', $avatarName);
            $user->avatar = $avatarName;
        }

        $user->save();

        if ($passwordChanged) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->with('success', 'Password changed successfully. Please login with your new credentials.');
        }

        return redirect()->route('profile.edit')->with('success', 'Profile updated successfully.');
    }
}

