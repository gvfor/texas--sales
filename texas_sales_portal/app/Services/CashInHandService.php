<?php

namespace App\Services;

use App\Models\CashInHand;
use App\Models\User;

class CashInHandService
{
    /**
     * Get cash-in-hand amount for a single salesman.
     * Returns null if user not found.
     *
     * @return array|null
     */
    public function getForUser(int $userId)
    {
        $user = User::find($userId);
        if (!$user) {
            return null;
        }

        $cashInHand = CashInHand::where('user_id', $userId)->first();

        return [
            'user_id'      => $userId,
            'salesman_name'=> $user->name,
            'amount'       => $cashInHand ? $cashInHand->amount : 0,
        ];
    }

    /**
     * Get cash-in-hand list for all salesmen.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getAll(): \Illuminate\Support\Collection
    {
        $salesmen   = User::whereIn('user_type', ['Salesman', 'Sales'])->get();
        $cashInHands = CashInHand::all()->keyBy('user_id');

        return $salesmen->map(function ($user) use ($cashInHands) {
            $record = $cashInHands->get($user->id);
            return [
                'user_id'        => $user->id,
                'salesman_name'  => $user->name,
                'salesman_email' => $user->email,
                'amount'         => $record ? $record->amount : 0,
                'updated_at'     => $record ? $record->updated_at : null,
            ];
        });
    }
}
