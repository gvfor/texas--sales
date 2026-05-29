<?php

namespace App\Services;

use App\Models\StaffMonthlyRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserApiService
{
    /**
     * List active users with optional filters.
     *
     * @param  array $filters  Keys: user_type, search
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function list(array $filters)
    {
        $query = User::where('is_active', true);

        if (!empty($filters['user_type'])) {
            $query->where('user_type', $filters['user_type']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('name')->get();
    }

    /**
     * Find a user by ID or return null.
     *
     * @return User|null
     */
    public function find(int $id)
    {
        return User::find($id);
    }

    /**
     * Increment a user's incentive field.
     *
     * @throws \InvalidArgumentException
     * @return User
     */
    public function addIncentive(int $id, float $amount): User
    {
        $user = User::find($id);
        if (!$user) {
            throw new \InvalidArgumentException('User not found.');
        }

        $user->incentive = max(0, (float)$user->incentive + $amount);
        $user->save();

        return $user;
    }

    /**
     * Set the monthly profit target for a user.
     * profit_target = monthly_target - profit_generated (can be negative indicating surplus).
     *
     * @throws \InvalidArgumentException
     * @return User
     */
    public function setProfitTarget(int $id, float $amount): User
    {
        $user = User::find($id);
        if (!$user) {
            throw new \InvalidArgumentException('User not found.');
        }

        $user->monthly_target = $amount;
        $user->profit_target  = $amount - $user->profit_generated;
        $user->save();

        return $user;
    }

    /**
     * Archive current stats to StaffMonthlyRecord and reset profit/incentive counters.
     * Wrapped in a DB transaction.
     *
     * @throws \InvalidArgumentException
     * @return User
     */
    public function resetStats(int $id): User
    {
        $user = User::find($id);
        if (!$user) {
            throw new \InvalidArgumentException('User not found.');
        }

        return DB::transaction(function () use ($user) {
            StaffMonthlyRecord::create([
                'user_id'          => $user->id,
                'month'            => now()->format('F'),
                'year'             => now()->year,
                'profit_generated' => $user->profit_generated,
                'incentive'        => $user->incentive,
                'profit_target'    => $user->monthly_target ?? 0,
                'target_achieved'  => $user->profit_generated >= ($user->monthly_target ?? 0),
            ]);

            $user->profit_generated = 0;
            $user->profit_target    = $user->monthly_target ?? 0;
            $user->save();

            return $user;
        });
    }

    /**
     * Get order-by-date monthly records for a user.
     *
     * @throws \InvalidArgumentException
     */
    public function getHistory(int $id)
    {
        $user = User::find($id);
        if (!$user) {
            throw new \InvalidArgumentException('User not found.');
        }

        return $user->monthlyRecords()->orderBy('created_at', 'desc')->get();
    }
}
