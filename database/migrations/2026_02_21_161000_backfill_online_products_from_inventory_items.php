<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('inventory_items') || !Schema::hasTable('online_products')) {
            return;
        }

        DB::table('inventory_items')
            ->orderBy('id')
            ->chunkById(500, function ($items): void {
                $itemIds = $items->pluck('id')->map(static fn ($id) => (int) $id)->all();
                $legacyIds = $items
                    ->pluck('legacy_product_id')
                    ->filter(static fn ($id) => $id !== null)
                    ->map(static fn ($id) => (int) $id)
                    ->all();

                $existingInventoryLinks = DB::table('online_products')
                    ->whereIn('inventory_item_id', $itemIds)
                    ->pluck('inventory_item_id')
                    ->map(static fn ($id) => (int) $id)
                    ->flip();

                $existingLegacyLinks = collect();
                if ($legacyIds !== []) {
                    $existingLegacyLinks = DB::table('online_products')
                        ->whereIn('legacy_product_id', $legacyIds)
                        ->pluck('legacy_product_id')
                        ->map(static fn ($id) => (int) $id)
                        ->flip();
                }

                $rows = [];
                $now = now();

                foreach ($items as $item) {
                    if ($existingInventoryLinks->has((int) $item->id)) {
                        continue;
                    }

                    if ($item->legacy_product_id !== null && $existingLegacyLinks->has((int) $item->legacy_product_id)) {
                        continue;
                    }

                    $rows[] = [
                        'legacy_product_id' => $item->legacy_product_id ? (int) $item->legacy_product_id : null,
                        'inventory_item_id' => $item->id,
                        'name' => $item->name,
                        'sku' => $item->sku,
                        'category' => $item->category,
                        'short_description' => null,
                        'stock' => (int) ($item->stock ?? 0),
                        'price' => (float) ($item->price ?? 0),
                        'image_path' => $item->image_path,
                        'is_active' => (bool) ($item->is_active ?? true),
                        'is_published' => false,
                        'sort_order' => 0,
                        'created_by' => $item->created_by,
                        'business_id' => $item->business_id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($rows !== []) {
                    DB::table('online_products')->insert($rows);
                }
            }, column: 'id');
    }

    public function down(): void
    {
        if (!Schema::hasTable('online_products')) {
            return;
        }

        DB::table('online_products')
            ->whereNotNull('inventory_item_id')
            ->where('is_published', false)
            ->delete();
    }
};
