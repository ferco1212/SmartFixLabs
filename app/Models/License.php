<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class License extends Model
{
    protected $fillable = [
        'key',
        'type',
        'duration_days',
        'price',
        'discount',
        'status',
        'generated_by',
        'redeemed_by',
        'redeemed_at',
    ];

    protected $casts = [
        'redeemed_at' => 'datetime',
        'price' => 'decimal:2',
        'discount' => 'decimal:2',
    ];

    public function getTotalPaidAttribute()
    {
        return max(0, $this->price - $this->discount);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function redeemer()
    {
        return $this->belongsTo(User::class, 'redeemed_by');
    }

    public function getExpiresAtAttribute()
    {
        if (!$this->redeemed_at) {
            return null;
        }
        return \Carbon\Carbon::parse($this->redeemed_at)->addDays((int) $this->duration_days);
    }

    public function getRemainingTimeAttribute()
    {
        if (!$this->redeemed_at) {
            return $this->duration_days . ' Días (Al canjear)';
        }

        $expiresAt = $this->expires_at;
        if ($expiresAt->isPast()) {
            return 'Expirada';
        }

        return $expiresAt->diffForHumans(['parts' => 2]);
    }
}
