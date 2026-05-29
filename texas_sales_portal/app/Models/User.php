<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'user_type',
        'is_active',
        'email_verified_at',
        'profit_target',
        'monthly_target',
        'profit_generated',
        'incentive',
        'last_login_at',
        'last_login_ip',
        'basic_salary',
        'housing_allowance',
        'transport_allowance',
        'avatar',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at'    => 'datetime',
        'is_active'            => 'boolean',
        'last_login_at'        => 'datetime',
        'profit_target'        => 'decimal:3',
        'profit_generated'     => 'decimal:3',
        'monthly_target'       => 'decimal:3',
        'incentive'            => 'decimal:3',
        'basic_salary'         => 'decimal:3',
        'housing_allowance'    => 'decimal:3',
        'transport_allowance'  => 'decimal:3',
    ];

    protected $appends = ['profit'];

    public function monthlyRecords()
    {
        return $this->hasMany(StaffMonthlyRecord::class);
    }

    /**
     * Add profit to the user and decrement target.
     * 
     * @param float $amount
     * @return void
     */
    public function addProfit($amount)
    {
        if ($amount <= 0) {
            return;
        }

        // Use a transaction to ensure atomicity
        \Illuminate\Support\Facades\DB::transaction(function () use ($amount) {
            // Atomic increment for profit_generated
            \Illuminate\Support\Facades\DB::table('users')->where('id', $this->id)->increment('profit_generated', $amount);

            // Atomic decrement for profit_target (only if it's non-zero/null to start with, or just always decrement to show surplus)
            // Usage of model attribute access $this->profit_target inside here might be stale, 
            // so we should use a query or refresh. 
            // Since we want to support the "surplus" logic (negative target), we can just decrement.
            // However, we strictly only want to decrement if a target exists (is set).
            // Let's check if the target is set (> 0 or != null). 
            // Actually, simply decrementing is fine. If it's 0, it goes to -amount (surplus).
            
            \Illuminate\Support\Facades\DB::table('users')->where('id', $this->id)->decrement('profit_target', $amount);
        });

        // Refresh model instance to reflect changes
        $this->refresh();
    }

    /**
     * Remove profit from the user and increment target (e.g. for cancellations).
     * 
     * @param float $amount
     * @return void
     */
    public function removeProfit($amount)
    {
        if ($amount <= 0) {
            return;
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($amount) {
            \Illuminate\Support\Facades\DB::table('users')->where('id', $this->id)->decrement('profit_generated', $amount);
            \Illuminate\Support\Facades\DB::table('users')->where('id', $this->id)->increment('profit_target', $amount);
        });

        $this->refresh();
    }

    /**
     * Accessor for profit (alias for profit_generated)
     */
    public function getProfitAttribute()
    {
        return $this->profit_generated;
    }
}
