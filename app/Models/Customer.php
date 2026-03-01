<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'name',
        'email',
        'phone',
        'address',
        'notes',
    ];

    public function business()
    {
        return $this->belongsTo(\App\Models\User::class, 'business_id');
    }

    public function repairs()
    {
        return $this->hasMany(\App\Models\Repair::class);
    }
}
