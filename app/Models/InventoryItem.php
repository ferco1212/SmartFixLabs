<?php

namespace App\Models;

use App\Support\MediaStorage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::addGlobalScope(new \App\Models\Scopes\TenantScope);
    }

    protected $fillable = [
        'legacy_product_id',
        'name',
        'sku',
        'category',
        'stock',
        'price',
        'image_path',
        'is_active',
        'created_by',
        'business_id',
    ];

    protected $appends = [
        'image_url',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function getImageUrlAttribute(): ?string
    {
        return MediaStorage::url($this->image_path);
    }

    public function business()
    {
        return $this->belongsTo(User::class, 'business_id');
    }

    public function onlineProducts()
    {
        return $this->hasMany(OnlineProduct::class, 'inventory_item_id');
    }

    public function repairs()
    {
        return $this->belongsToMany(Repair::class, 'inventory_item_repair')
                    ->withPivot('quantity', 'unit_cost_at_time', 'unit_price_at_time')
                    ->withTimestamps();
    }
}
