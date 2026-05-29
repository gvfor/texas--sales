<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesVisaApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'country_id',
        'visa_pack_id',
        'visa_pack_name',
        'user_id',
        'client_type',
        'agent',
        'agent_id',
        'visa_document',
        'approval_note',
        'rejection_document',
        'rejection_note',
        'refund_note',
        'payable_amount',
        'advance_paid_amount',
        'balance_amount',
        'bank_id',
        'bank_name',
        'head_id',
        'processing_status',
    ];

    protected $appends = ['is_inhouse', 'booking_ref'];

    public function head()
    {
        return $this->belongsTo(Head::class, 'head_id');
    }

    public function getBookingRefAttribute()
    {
        return 'TXNVISA' . $this->id;
    }

    public function getIsInhouseAttribute()
    {
        return $this->applicants->contains('is_inhouse', 1);
    }

    public function applicants()
    {
        return $this->hasMany(SalesVisaApplicant::class, 'sales_visa_application_id');
    }

    protected $casts = [
        'payable_amount' => 'decimal:3',
        'advance_paid_amount' => 'decimal:3',
        'balance_amount' => 'decimal:3',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
