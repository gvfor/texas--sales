<?php

namespace App\Services;

use App\Models\Head;

class HeadApiService
{
    /**
     * Return all active heads formatted for the external API.
     *
     * @return \Illuminate\Support\Collection
     */
    public function listActive(): \Illuminate\Support\Collection
    {
        return Head::where('status', 'active')
            ->where(function ($query) {
                $query->where('type', '!=', 'agent')
                      ->orWhereNull('type');
            })
            ->select('id', 'first_name', 'last_name', 'user_id', 'balance', 'balance_amount', 'mobile_no', 'email', 'status', 'created_by', 'wallet')
            ->get()
            ->map(function ($head) {
                return [
                    'id'         => $head->id,
                    'name'       => $head->name,
                    'first_name' => $head->first_name,
                    'last_name'  => $head->last_name,
                    'balance'    => (float) $head->balance_amount,
                    'wallet'     => (float) ($head->wallet ?? 0),
                    'user_id'    => $head->user_id,
                    'mobile_no'  => $head->mobile_no,
                    'email'      => $head->email,
                    'salesman_id'=> $head->created_by,
                ];
            });
    }

    /**
     * Credit a head's wallet balance (called from Accounts Portal Sales Return).
     *
     * @param  int    $headId
     * @param  float  $amount
     * @param  string $description
     * @return Head
     * @throws \Exception
     */
    public function creditWallet(int $headId, float $amount, string $description = 'Sales Return Refund', ?string $serviceType = null, ?int $serviceId = null): Head
    {
        if ($amount <= 0) {
            throw new \Exception('Credit amount must be greater than zero.');
        }

        return \DB::transaction(function () use ($headId, $amount, $description, $serviceType, $serviceId) {
            $head = Head::lockForUpdate()->findOrFail($headId);

            $head->wallet = (float) ($head->wallet ?? 0) + $amount;
            $head->save();

            // Log in head ledger
            \App\Models\HeadLedger::create([
                'head_id'      => $head->id,
                'service_type' => $serviceType ?? 'sales_return',
                'service_id'   => $serviceId ?? (int) (microtime(true) * 1000),
                'debit'        => 0,
                'credit'       => $amount,
                'description'  => $description,
            ]);

            return $head;
        });
    }

    /**
     * Return all active heads with financial summary for the external API.
     *
     * @return \Illuminate\Support\Collection
     */
    public function listHeadsSummary(): \Illuminate\Support\Collection
    {
        return Head::where('status', 'active')
            ->with(['ledgers'])
            ->get()
            ->map(function ($head) {
                return [
                    'id'               => $head->id,
                    'user_id'          => $head->user_id,
                    'name'             => $head->name,
                    'balance'          => (float) $head->balance_amount,
                    'wallet'           => (float) ($head->wallet ?? 0),
                    'advance_paid'     => (float) $head->ledgers->sum('credit'),
                    'payable_amount'   => (float) $head->ledgers->sum('debit'),
                    'services_booked'  => $head->ledgers->whereNotNull('service_id')
                                            ->unique(function ($item) {
                                                return $item->service_type . $item->service_id;
                                            })->count(),
                    'email'            => $head->email,
                    'mobile_no'        => $head->mobile_no,
                    'status'           => $head->status,
                ];
            });
    }

    /**
     * Debit a head's wallet balance (manual deduction).
     *
     * @param  int    $headId
     * @param  float  $amount
     * @param  string $reason
     * @return Head
     * @throws \Exception
     */
    public function debitWallet(int $headId, float $amount, string $reason): Head
    {
        if ($amount <= 0) {
            throw new \Exception('Debit amount must be greater than zero.');
        }

        return \DB::transaction(function () use ($headId, $amount, $reason) {
            $head = Head::lockForUpdate()->findOrFail($headId);

            if ($head->wallet < $amount) {
                throw new \Exception('Insufficient wallet balance.');
            }

            $head->wallet = (float) ($head->wallet ?? 0) - $amount;
            $head->save();

            // Log in head ledger
            \App\Models\HeadLedger::create([
                'head_id'      => $head->id,
                'service_type' => 'manual_debit',
                'service_id'   => (int) (microtime(true) * 1000),
                'debit'        => $amount,
                'credit'       => 0,
                'description'  => $reason,
            ]);

            return $head;
        });
    }

    /**
     * Get detailed head info including recent ledger history.
     *
     * @param  int $id
     * @return array
     */
    public function getHeadDetails(int $id): array
    {
        $head = Head::with(['ledgers' => function($q) {
            $q->orderBy('created_at', 'desc')->limit(30);
        }])->findOrFail($id);

        return [
            'id'             => $head->id,
            'user_id'        => $head->user_id,
            'name'           => $head->name,
            'first_name'     => $head->first_name,
            'last_name'      => $head->last_name,
            'balance'        => (float) $head->balance_amount,
            'wallet'         => (float) ($head->wallet ?? 0),
            'email'          => $head->email,
            'mobile_no'      => $head->mobile_no,
            'status'         => $head->status,
            'ledgers'        => $head->ledgers
        ];
    }
}
