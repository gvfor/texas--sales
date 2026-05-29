<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesVisaApplicant extends Model
{
    use HasFactory;

    protected $fillable = [
        'sales_visa_application_id',
        'visa_app_id',
        'payment_reference',
        'payment_method',
        'payment_status',
        'payment_proof',
        'processed_by',
        'payment_confirmed_by',
        'prefix',
        'f_name',
        'l_name',
        'dob',
        'nationality',
        'care_of',
        'contact_no',
        'email_id',
        'passport_no',
        'iqama_hotel_no',
        'payable_amount',
        'advance_paid_amount',
        'balance_amount',
        'bank_doc',
        'passport_front',
        'passport_back',
        'is_inhouse',
        'supplier_id',
        'expected_supplier_cost',
        'supplier_name',
        'profit',
        'bank_id',
        'bank_name',
        'head_id',
        'govt_fee_amount',
        'govt_fee_transaction_no',
        'govt_fee_payment_proof',
    ];

    protected $appends = ['booking_ref'];

    public function getBookingRefAttribute()
    {
        return 'TXNVIS' . $this->sales_visa_application_id;
    }

    protected $casts = [
        'payable_amount' => 'decimal:3',
        'advance_paid_amount' => 'decimal:3',
        'balance_amount' => 'decimal:3',
        'expected_supplier_cost' => 'decimal:3',
        'profit' => 'decimal:3',
        'dob' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::saved(function ($applicant) {
            $applicant->syncParentBalance();
        });

        static::deleted(function ($applicant) {
            $applicant->syncParentBalance();
        });
    }

    public function syncParentBalance()
    {
        if ($this->application) {
            $totalPayable = $this->application->applicants()->sum('payable_amount');
            $totalPaid = $this->application->applicants()->sum('advance_paid_amount');
            
            $this->application->update([
                'payable_amount' => $totalPayable,
                'advance_paid_amount' => $totalPaid,
                'balance_amount' => max(0, $totalPayable - $totalPaid)
            ]);
        }
    }

    public function govtFees()
    {
        return $this->hasMany(SalesVisaGovtFee::class, 'sales_visa_applicant_id');
    }

    public function application()
    {
        return $this->belongsTo(SalesVisaApplication::class, 'sales_visa_application_id');
    }

    public function head()
    {
        return $this->belongsTo(Head::class, 'head_id');
    }
}
