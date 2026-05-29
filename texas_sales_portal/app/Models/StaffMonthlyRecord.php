<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffMonthlyRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'month',
        'year',
        'profit_generated',
        'incentive',
        'salary',
        'profit_target',
        'monthly_target',
        'target_achieved',
    ];

    protected $casts = [
        'profit_generated' => 'decimal:3',
        'incentive'        => 'decimal:3',
        'salary'           => 'decimal:3',
        'profit_target'    => 'decimal:3',
        'monthly_target'   => 'decimal:3',
        'target_achieved'  => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
