<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RepairTransferRequest extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\TenantScope);
    }

    protected $fillable = [
        'repair_id',
        'business_id',
        'requester_id',
        'from_user_id',
        'from_approved_by',
        'from_approved_at',
        'to_user_id',
        'to_approved_by',
        'to_approved_at',
        'status',
        'reason',
        'decided_by',
        'owner_approved_by',
        'owner_approved_at',
        'decided_at',
        'decision_note',
    ];

    protected $casts = [
        'from_approved_at' => 'datetime',
        'to_approved_at' => 'datetime',
        'owner_approved_at' => 'datetime',
        'decided_at' => 'datetime',
    ];

    public function repair()
    {
        return $this->belongsTo(Repair::class);
    }

    public function business()
    {
        return $this->belongsTo(User::class, 'business_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function fromUser()
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser()
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    public function fromApprovedBy()
    {
        return $this->belongsTo(User::class, 'from_approved_by');
    }

    public function toApprovedBy()
    {
        return $this->belongsTo(User::class, 'to_approved_by');
    }

    public function ownerApprovedBy()
    {
        return $this->belongsTo(User::class, 'owner_approved_by');
    }

    public function decidedBy()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
