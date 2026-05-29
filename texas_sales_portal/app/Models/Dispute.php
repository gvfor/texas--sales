<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Dispute extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'disputable_id',
        'disputable_type',
        'subject',
        'description',
        'is_refund',
        'refund_amount',
        'approved_refund_amount',
        'head_id',
        'refund_processed',
        'status',
        'resolution',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at'            => 'datetime',
        'is_refund'              => 'boolean',
        'refund_amount'          => 'decimal:3',
        'approved_refund_amount' => 'decimal:3',
        'refund_processed'       => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function disputable()
    {
        return $this->morphTo();
    }

    public function head()
    {
        return $this->belongsTo(Head::class);
    }

    /**
     * Whether this dispute is awaiting action (open).
     */
    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    /**
     * Whether refund is pending accountant approval.
     */
    public function isPendingRefund(): bool
    {
        return $this->is_refund && $this->status === 'open';
    }
}
