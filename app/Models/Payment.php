<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'business_id',
        'repair_id',
        'created_by',
        'amount',
        'payment_method',
        'payment_type',
        'reference_number',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function business()
    {
        return $this->belongsTo(User::class, 'business_id');
    }

    public function repair()
    {
        return $this->belongsTo(Repair::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
