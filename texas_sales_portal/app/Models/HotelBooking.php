<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HotelBooking extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'prefix',
        'guest_name',
        'client_type',
        'care_of',
        'agent',
        'agent_id',
        'is_inhouse',
        'supplier_id',
        'supplier_name',
        'expected_supplier_cost',
        'country',
        'days',
        'check_in_date',
        'payable_amount',
        'advance_paid_amount',
        'balance_amount',
        'profit',
        'payment_method',
        'payment_status',
        'payment_reference',
        'order_status',
        'bank_id',
        'bank_name',
        'head_id',
        'payment_proof',
    ];

    protected $casts = [
        'payable_amount' => 'decimal:3',
        'advance_paid_amount' => 'decimal:3',
        'balance_amount' => 'decimal:3',
        'expected_supplier_cost' => 'decimal:3',
        'profit' => 'decimal:3',
        'check_in_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = ['booking_ref'];

    public function getBookingRefAttribute()
    {
        return 'TXNHT' . $this->id;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function head()
    {
        return $this->belongsTo(Head::class, 'head_id');
    }
}
