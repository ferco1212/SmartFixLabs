<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Repair extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\TenantScope);
    }

    public function brand() { return $this->belongsTo(Brand::class); }
    public function deviceModel() { return $this->belongsTo(DeviceModel::class); }
    public function technician() { return $this->belongsTo(User::class, 'technician_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function business() { return $this->belongsTo(User::class, 'business_id'); }
    public function customer() { return $this->belongsTo(Customer::class); }
    
    public function parentRepair() { return $this->belongsTo(Repair::class, 'parent_repair_id'); }
    
    public function assistingTechnicians()
    {
        return $this->belongsToMany(User::class, 'repair_user', 'repair_id', 'user_id')
                    ->withPivot('role')
                    ->withTimestamps();
    }

    public function parts()
    {
        return $this->belongsToMany(InventoryItem::class, 'inventory_item_repair')
                    ->withPivot('quantity', 'unit_cost_at_time', 'unit_price_at_time')
                    ->withTimestamps();
    }

    public function transferRequests()
    {
        return $this->hasMany(RepairTransferRequest::class);
    }

    public function activities()
    {
        return $this->hasMany(RepairActivityLog::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(RepairActivityLog::class)->latest('id');
    }

    // protected $fillable = [ ... ]; // Using guarded = [] instead

    protected $casts = [
        'completed_at' => 'datetime',
        'tracking_enabled_at' => 'datetime',
        'photos' => 'array',
        'terms_accepted' => 'boolean',
        'is_warranty_claim' => 'boolean',
    ];

    public static function generateTrackingCode(int $maxAttempts = 8): string
    {
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $raw = Str::upper(Str::random(8));
            $candidate = 'SF-' . substr($raw, 0, 4) . '-' . substr($raw, 4, 4);

            if (!self::where('tracking_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new \RuntimeException('No se pudo generar un codigo de seguimiento unico.');
    }
}
