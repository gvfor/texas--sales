<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HolidayPackageDocument extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'holiday_package_id',
        'service_name',
        'document_path'
    ];

    /**
     * Get the package that owns the document.
     */
    public function package()
    {
        return $this->belongsTo(HolidayPackage::class, 'holiday_package_id');
    }

    /**
     * Get the full URL for the document.
     */
    public function getDocumentUrlAttribute()
    {
        if (!$this->document_path) {
            return null;
        }

        return url('storage/app/public/' . ltrim($this->document_path, '/'));
    }

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['document_url'];
}