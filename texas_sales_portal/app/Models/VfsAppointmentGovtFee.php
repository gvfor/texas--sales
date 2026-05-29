<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VfsAppointmentGovtFee extends Model
{
    use HasFactory;

    protected $table = 'vfs_appointment_govt_fees';

    protected $fillable = [
        'vfs_appointment_id',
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

    public function appointment()
    {
        return $this->belongsTo(VfsAppointment::class, 'vfs_appointment_id');
    }
}
