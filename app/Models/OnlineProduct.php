<?php

namespace App\Models;

use App\Support\MediaStorage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OnlineProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'legacy_product_id',
        'inventory_item_id',
        'name',
        'sku',
        'category',
        'short_description',
        'stock',
        'price',
        'image_path',
        'is_active',
        'is_published',
        'sort_order',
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
            'is_published' => 'boolean',
        ];
    }

    public function getImageUrlAttribute(): ?string
    {
        $directUrl = MediaStorage::url($this->image_path);
        if ($directUrl) {
            return $directUrl;
        }

        // If catalog image is empty, reuse inventory image when linked.
        $inventoryImagePath = null;
        if ($this->relationLoaded('inventoryItem')) {
            $inventoryImagePath = $this->inventoryItem?->image_path;
        } elseif ($this->inventory_item_id) {
            $inventoryImagePath = InventoryItem::query()
                ->where('id', $this->inventory_item_id)
                ->value('image_path');
        }

        $inventoryUrl = MediaStorage::url($inventoryImagePath);
        if ($inventoryUrl) {
            return $inventoryUrl;
        }

        return asset('images/placeholders/product-no-image.svg');
    }

    public function scopePublicCatalog($query)
    {
        return $query->where('is_published', true)->where('is_active', true);
    }

    public function business()
    {
        return $this->belongsTo(User::class, 'business_id');
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
