<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FlightPassenger extends Model
{
    use HasFactory;

    protected $fillable = [
        'flight_booking_id',
        'prefix',
        'passenger_name',
        'payable_amount',
        'is_inhouse',
        'supplier_id',
        'supplier_name',
        'expected_supplier_cost',
        'profit',
    ];

    protected $casts = [
        'payable_amount' => 'decimal:3',
        'expected_supplier_cost' => 'decimal:3',
        'profit' => 'decimal:3',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function booking()
    {
        return $this->belongsTo(FlightBooking::class, 'flight_booking_id');
    }
}
