<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Receipt extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'receipts';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'created_by',
        'receipt_id',
        'head_id',
        'narration',
        'service',
        'booking_id',
        'amount',
        'payment_mode',
        'bank_id',
        'bank_name',
        'payment_reference',
        'payment_proof',
        'agent_id',
        'agent_name',
        'status'
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'formatted_amount',
        'formatted_service',
        'status_badge_class',
        'status_label',
        'client_name'
    ];

    /**
     * Get formatted service name
     */
    public function getFormattedServiceAttribute()
    {
        return strtoupper(str_replace('_', ' ', $this->service));
    }

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'amount' => 'decimal:3',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the client name (Head name or Agent name)
     */
    public function getClientNameAttribute()
    {
        if ($this->head) {
            return $this->head->name;
        }
        return $this->agent_name;
    }

    /**
     * Boot the model and generate receipt_id automatically
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($receipt) {
            if (empty($receipt->receipt_id)) {
                $receipt->receipt_id = self::generateReceiptId();
            }
        });
    }

    /**
     * Generate unique receipt ID
     *
     * @return string
     */
    private static function generateReceiptId()
    {
        do {
            $receiptId = 'INV' . rand(1000, 9999);
        } while (self::where('receipt_id', $receiptId)->exists());

        return $receiptId;
    }

    /**
     * Get the head that owns the receipt
     */
    public function head()
    {
        return $this->belongsTo(Head::class);
    }

    /**
     * Get the user who created this receipt
     */
    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Scope to filter receipts by user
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
        return number_format($this->amount, 3) . ' BHD';
    }

    /**
     * Get status badge class
     */
    public function getStatusBadgeClassAttribute()
    {
        return [
            'pending' => 'text-light-warning',
            'collection' => 'text-light-warning',
            'collected' => 'text-light-info',
            'success' => 'text-light-success'
        ][$this->status] ?? 'text-light-secondary';
    }

    /**
     * Get status label
     */
    public function getStatusLabelAttribute()
    {
        return strtoupper($this->status);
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
        return $query->where('status', $status);
    }

    /**
     * Scope to filter by payment mode
     */
    public function scopeByPaymentMode($query, $mode)
    {
        return $query->where('payment_mode', $mode);
    }

    /**
     * Relationship: salesman who created this receipt
     */
    public function salesman()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}