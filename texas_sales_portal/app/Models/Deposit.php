<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Deposit extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'amount',
        'status',
        'type',
        'destination_id', // ID of the Bank or Account
        'narration',
        'date',
        'payment_proof',
        'api_transaction_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
