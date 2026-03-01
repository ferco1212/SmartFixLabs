<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Quote extends Model
{
    use HasFactory;

    protected $fillable = [
        'quote_number',
        'customer_name',
        'device',
        'fault_description',
        'total_amount',
        'status',
        'items',
        'created_by',
        'business_id',
    ];

    protected $casts = [
        'items' => 'array',
    ];

    public function business()
    {
        return $this->belongsTo(User::class, 'business_id');
    }
}
