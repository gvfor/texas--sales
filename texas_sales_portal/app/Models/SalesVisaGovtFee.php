<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesVisaGovtFee extends Model
{
    use HasFactory;

    protected $table = 'sales_visa_govt_fees';

    protected $fillable = [
        'sales_visa_applicant_id',
        'amount',
        'transaction_no',
        'payment_proof',
        'govt_fee_description',
    ];

    protected $casts = [
        'amount' => 'decimal:3',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function applicant()
    {
        return $this->belongsTo(SalesVisaApplicant::class, 'sales_visa_applicant_id');
    }
}
