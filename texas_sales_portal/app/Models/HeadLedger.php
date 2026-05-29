<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HeadLedger extends Model
{
    use HasFactory;

    protected $fillable = [
        'head_id',
        'service_type',
        'service_id',
        'debit',
        'credit',
        'description',
    ];

    protected $casts = [
        'debit' => 'decimal:3',
        'credit' => 'decimal:3',
    ];

    public function head()
    {
        return $this->belongsTo(Head::class);
    }
}
