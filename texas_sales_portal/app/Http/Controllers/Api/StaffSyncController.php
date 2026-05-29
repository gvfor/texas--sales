<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * StaffSyncController
 *
 * Receives staff sync updates from the Main App (Operations Portal).
 * Updates user details for Sales and Admin staff.
 */
class StaffSyncController extends Controller
{
    public function sync(Request $request)
    {
        Log::info('Incoming Staff Sync Request', [
            'headers' => $request->headers->all(),
            'data'    => $request->all()
        ]);

        // Verify the sync key
        $syncKey = $request->header('X-SYNC-KEY');
        $validKey = config('services.staff_sync_key');

        if (!$syncKey || $syncKey !== $validKey) {
            Log::warning('Staff sync unauthorized', [
                'provided_key' => $syncKey,
                'expected_key_exists' => !empty($validKey)
            ]);
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $request->validate([
            'email'     => 'required|email',
            'name'      => 'required|string',
            'user_type' => 'required|string',
        ]);

        $email    = $request->email;
        $name     = $request->name;
        $userType = $request->user_type;

        // Process Sales and Admin syncs
        if (!in_array($userType, ['Sales', 'Admin'])) {
             // If existing user had a Sales/Admin role but role changed to something else,
             // we could optionally deactivate them or just skip.
             return response()->json(['status' => 'ok', 'message' => 'Non-sales role, skipped portal sync']);
        }

        // Update or create the user locally
        $user = User::where('email', $email)->first();

        if ($user) {
            $updateData = [
                'name'      => $name,
                'user_type' => $userType,
            ];

            // If a password was provided in the sync, update it too
            if ($request->filled('password')) {
                $updateData['password'] = Hash::make($request->password);
            }

            $user->update($updateData);
            Log::info('Sales portal staff synced (update)', ['email' => $email]);
        } else {
            // New user
            $password = $request->filled('password')
                ? Hash::make($request->password)
                : Hash::make(uniqid()); // random placeholder

            User::create([
                'name'              => $name,
                'email'             => $email,
                'password'          => $password,
                'user_type'         => $userType,
                'is_active'         => true,
                'email_verified_at' => now(),
            ]);
            Log::info('Sales portal staff synced (new user)', ['email' => $email]);
        }

        return response()->json(['status' => 'ok', 'message' => 'Staff synced successfully']);
    }
}
