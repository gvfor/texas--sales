<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HolidayPackageGovtFee extends Model
{
    use HasFactory;

    protected $table = 'holiday_package_govt_fees';

    protected $fillable = [
        'holiday_package_id',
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

    public function package()
    {
        return $this->belongsTo(HolidayPackage::class, 'holiday_package_id');
    }
}
