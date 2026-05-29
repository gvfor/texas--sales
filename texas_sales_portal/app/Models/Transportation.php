<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transportation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'created_by',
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
        'pickup',
        'drop',
        'drop_date',
        'drop_time',
        'payable_amount',
        'advance_paid_amount',
        'balance_amount',
        'payment_method',
        'vehicle',
        'payment_status',
        'payment_reference',
        'is_edited',
        'bank_id',
        'bank_name',
        'head_id',
        'payment_proof',
        'client_type',
    ];

    protected $casts = [
        'payable_amount' => 'decimal:3',
        'advance_paid_amount' => 'decimal:3',
        'balance_amount' => 'decimal:3',
        'expected_supplier_cost' => 'decimal:3',
        'profit' => 'decimal:3',
        'drop_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = ['booking_ref'];

    public function getBookingRefAttribute()
    {
        return 'TXNTRNSP' . $this->id;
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
