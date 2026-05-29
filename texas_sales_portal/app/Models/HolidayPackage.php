<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class HolidayPackage extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'holiday_packages';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'created_by',
        'client_type',
        'agent',
        'agent_id',
        'booking_id',
        'head_id',
        'prefix',
        'passenger_name',
        'country',
        'days',
        'payable_amount',
        'advance_paid_amount',
        'balance_amount',
        'payment_mode',
        'payment_proof',
        'payment_status',
        'payment_reference',
        'processing_status',
        'is_inhouse',
        'supplier_id',
        'supplier_name',
        'expected_supplier_cost',
        'profit',
        'bank_id',
        'bank_name',
        'holiday_app_id',
    ];

    /**
     * The relationships that should always be loaded.
     *
     * @var array
     */
    protected $with = ['documents', 'govtFees'];

    /**
     * Get the documents for the holiday package.
     */
    public function documents()
    {
        return $this->hasMany(HolidayPackageDocument::class, 'holiday_package_id');
    }

    /**
     * Get the government fees for the holiday package.
     */
    public function govtFees()
    {
        return $this->hasMany(HolidayPackageGovtFee::class, 'holiday_package_id');
    }

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'payable_amount' => 'decimal:3',
        'advance_paid_amount' => 'decimal:3',
        'balance_amount' => 'decimal:3',
        'expected_supplier_cost' => 'decimal:3',
        'profit' => 'decimal:3',
        'days' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['booking_ref'];

    /**
     * Boot the model and generate booking_id automatically
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($package) {
            if (empty($package->booking_id)) {
                $package->booking_id = self::generateBookingId();
            }
        });
    }

    /**
     * Generate unique booking ID
     *
     * @return string
     */
    private static function generateBookingId()
    {
        $lastPackage = self::orderBy('id', 'desc')->first();
        $number = $lastPackage ? (int)substr($lastPackage->booking_id, 4) + 1 : 1;
        return 'TXHP' . str_pad($number, 3, '0', STR_PAD_LEFT);
    }

    public function head()
    {
        return $this->belongsTo(Head::class, 'head_id');
    }

    /**
     * Get the user who created this holiday package
     */
    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Get booking reference alias
     */
    public function getBookingRefAttribute()
    {
        return 'TXNHP' . $this->id;
    }

    /**
     * Scope to filter holiday packages by user
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('created_by', $userId);
    }

    /**
     * Get formatted amount
     */
    public function getFormattedAmountAttribute()
    {
        return number_format($this->payable_amount, 3) . ' BHD';
    }

    /**
     * Get status badge class
     */
    public function getStatusBadgeClassAttribute()
    {
        return [
            'pending' => 'text-light-warning',
            'confirmed' => 'text-light-info',
            'completed' => 'text-light-success',
            'success' => 'text-light-success',
            'cancelled' => 'text-light-danger'
        ][$this->processing_status] ?? 'text-light-secondary';
    }

    /**
     * Get status label
     */
    public function getStatusLabelAttribute()
    {
        return strtoupper($this->processing_status);
    }

    /**
     * Get payment mode label
     */
    public function getPaymentModeLabel()
    {
        return strtoupper($this->payment_mode);
    }

    /**
     * Scope to filter by status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('processing_status', $status);
    }

}
