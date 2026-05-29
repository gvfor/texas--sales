<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class VfsAppointment extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'vfs_appointments';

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
        'vfs_id',
        'vfs_app_id',
        'vfs_doc',
        'verified_reciept',
        'rejected_reciept',
        'head_id',
        'prefix',
        'name',
        'country',
        'visa_type',
        'appointment_date',
        'appointment_time',
        'description',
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
    ];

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
     * Boot the model and generate vfs_id automatically
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($vfs) {
            if (empty($vfs->vfs_id)) {
                $vfs->vfs_id = self::generateVfsId();
            }
        });
    }

    /**
     * Generate unique VFS ID
     *
     * @return string
     */
    private static function generateVfsId()
    {
        $lastVfs = self::orderBy('id', 'desc')->first();
        $number = $lastVfs ? (int)substr($lastVfs->vfs_id, 5) + 1 : 1;
        return 'TXVFS' . str_pad($number, 3, '0', STR_PAD_LEFT);
    }

    public function head()
    {
        return $this->belongsTo(Head::class, 'head_id');
    }

    public function govtFees()
    {
        return $this->hasMany(VfsAppointmentGovtFee::class, 'vfs_appointment_id');
    }

    /**
     * Get the user who created this VFS appointment
     */
    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Scope to filter VFS appointments by user
     */
    /**
     * Get booking reference alias
     */
    public function getBookingRefAttribute()
    {
        return 'TXNVFS' . $this->id;
    }

    /**
     * Scope to filter VFS appointments by user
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
     * Get visa type label
     */
    public function getVisaTypeLabelAttribute()
    {
        return ucfirst($this->visa_type);
    }

    /**
     * Scope to filter by status
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('processing_status', $status);
    }

    /**
     * Scope to filter by visa type
     */
    public function scopeByVisaType($query, $type)
    {
        return $query->where('visa_type', $type);
    }

}
