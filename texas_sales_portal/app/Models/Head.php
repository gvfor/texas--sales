<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Head extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'heads';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'created_by',
        'user_id',
        'type',
        'first_name',
        'last_name',
        'mobile_no',
        'email',
        'nationality',
        'balance',
        'balance_amount',
        'wallet',
        'address',
        'status'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'balance' => 'decimal:3',
        'wallet' => 'decimal:3',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];
    
    /**
     * Appends
     */
    protected $appends = ['name', 'net_balance', 'formatted_net_balance'];

    /**
     * Boot the model and generate user_id automatically
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($head) {
            if (empty($head->user_id)) {
                $head->user_id = self::generateUserId();
            }
        });
    }

    /**
     * Generate unique user ID
     *
     * @return string
     */
    private static function generateUserId()
    {
        do {
            $userId = 'TX' . rand(100, 999);
        } while (self::where('user_id', $userId)->exists());

        return $userId;
    }

    /**
     * Scope to get only active heads
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope to get heads for current user
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('created_by', $userId);
    }

    /**
     * Get the user who created this head
     */
    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Get formatted balance
     */
    public function getFormattedBalanceAttribute()
    {
        return number_format($this->balance_amount, 3) . ' BHD';
    }

    /**
     * Get formatted wallet balance
     */
    public function getFormattedWalletAttribute()
    {
        return number_format($this->wallet ?? 0, 3) . ' BHD';
    }
    
    /**
     * Get Full Name Attribute
     */
    public function getNameAttribute()
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    /**
     * Get net balance attribute (Wallet - Debt)
     */
    public function getNetBalanceAttribute()
    {
        return (float)(($this->wallet ?? 0) - ($this->balance_amount ?? 0));
    }

    /**
     * Get formatted net balance
     */
    public function getFormattedNetBalanceAttribute()
    {
        return number_format($this->net_balance, 3) . ' BHD';
    }

    /**
     * Get all ledger entries for this head
     */
    public function ledgers()
    {
        return $this->hasMany(HeadLedger::class, 'head_id');
    }
}