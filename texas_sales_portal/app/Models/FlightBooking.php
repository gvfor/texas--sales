<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlightBooking extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'client_type',
        'agent',
        'agent_id',
        'care_of',
        'from_location',
        'to_location',
        'payment_method',
        'payment_status',
        'payment_reference',
        'advance_paid_amount',
        'payable_amount',
        'balance_amount',
        'bank_id',
        'bank_name',
        'head_id',
        'payment_proof',
    ];

    protected $casts = [
        'advance_paid_amount' => 'decimal:3',
        'payable_amount' => 'decimal:3',
        'balance_amount' => 'decimal:3',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = ['is_inhouse', 'booking_ref'];

    public function getBookingRefAttribute()
    {
        return 'TXNFT' . $this->id;
    }

    public function getIsInhouseAttribute()
    {
        return $this->passengers->contains('is_inhouse', 1);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function head()
    {
        return $this->belongsTo(Head::class);
    }

    public function passengers()
    {
        return $this->hasMany(FlightPassenger::class);
    }
}
