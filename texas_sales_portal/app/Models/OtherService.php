<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OtherService extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'created_by',
        'client_type',
        'prefix',
        'name',
        'care_of',
        'agent',
        'agent_id',
        'is_inhouse',
        'supplier_id',
        'supplier_name',
        'expected_supplier_cost',
        'profit',
        'service_name',
        'narration',
        'payable_amount',
        'advance_paid_amount',
        'balance_amount',
        'payment_method',
        'payment_status',
        'payment_reference',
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
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = ['booking_ref'];

    public function getBookingRefAttribute()
    {
        return 'TXNOTH' . $this->id;
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function head()
    {
        return $this->belongsTo(Head::class, 'head_id');
    }
}
