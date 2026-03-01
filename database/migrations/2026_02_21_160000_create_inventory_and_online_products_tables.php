<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('inventory_items')) {
            Schema::create('inventory_items', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('legacy_product_id')->nullable()->unique();
                $table->string('name');
                $table->string('sku', 80);
                $table->string('category', 100)->default('General');
                $table->integer('stock')->default(0);
                $table->decimal('price', 10, 2)->default(0);
                $table->string('image_path')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'sku'], 'inventory_items_business_sku_unique');
                $table->index(['business_id', 'is_active', 'stock'], 'inventory_items_business_active_stock_idx');
                $table->index('created_by', 'inventory_items_created_by_idx');
            });
        }

        if (!Schema::hasTable('online_products')) {
            Schema::create('online_products', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('legacy_product_id')->nullable()->unique();
                $table->foreignId('inventory_item_id')->nullable()->constrained('inventory_items')->nullOnDelete();
                $table->string('name');
                $table->string('sku', 80)->nullable();
                $table->string('category', 100)->default('General');
                $table->string('short_description', 500)->nullable();
                $table->integer('stock')->default(0);
                $table->decimal('price', 10, 2)->default(0);
                $table->string('image_path')->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_published')->default(false);
                $table->integer('sort_order')->default(0);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('business_id')->nullable();
                $table->timestamps();

                $table->index(['business_id', 'is_published', 'is_active'], 'online_products_business_public_active_idx');
                $table->index(['business_id', 'sort_order', 'name'], 'online_products_business_sort_name_idx');
                $table->index('created_by', 'online_products_created_by_idx');
            });
        }

        $this->migrateLegacyProducts();
    }

    public function down(): void
    {
        Schema::dropIfExists('online_products');
        Schema::dropIfExists('inventory_items');
    }

    private function migrateLegacyProducts(): void
    {
        if (!Schema::hasTable('products')) {
            return;
        }

        $hasBusinessId = Schema::hasColumn('products', 'business_id');
        $hasCreatedBy = Schema::hasColumn('products', 'created_by');
        $hasIsPublic = Schema::hasColumn('products', 'is_public');

        $columns = [
            'id',
            'name',
            'sku',
            'category',
            'stock',
            'price',
            'image_path',
            'is_active',
            'created_at',
            'updated_at',
        ];

        if ($hasCreatedBy) {
            $columns[] = 'created_by';
        }

        if ($hasBusinessId) {
            $columns[] = 'business_id';
        }

        if ($hasIsPublic) {
            $columns[] = 'is_public';
        }

        DB::table('products')
            ->select($columns)
            ->orderBy('id')
            ->chunkById(500, function ($products) use ($hasBusinessId, $hasCreatedBy, $hasIsPublic): void {
                $inventoryRows = [];
                $legacyIds = [];
                $now = now();

                foreach ($products as $product) {
                    $legacyIds[] = (int) $product->id;

                    $inventoryRows[] = [
                        'legacy_product_id' => (int) $product->id,
                        'name' => (string) $product->name,
                        'sku' => (string) ($product->sku ?: 'LEGACY-' . $product->id),
                        'category' => (string) ($product->category ?: 'General'),
                        'stock' => (int) ($product->stock ?? 0),
                        'price' => (float) ($product->price ?? 0),
                        'image_path' => $product->image_path,
                        'is_active' => (bool) ($product->is_active ?? true),
                        'created_by' => $hasCreatedBy ? ($product->created_by ?? null) : null,
                        'business_id' => $hasBusinessId ? ($product->business_id ?? null) : null,
                        'created_at' => $product->created_at ?? $now,
                        'updated_at' => $product->updated_at ?? $now,
                    ];
                }

                if ($inventoryRows !== []) {
                    DB::table('inventory_items')->upsert(
                        $inventoryRows,
                        ['legacy_product_id'],
                        ['name', 'sku', 'category', 'stock', 'price', 'image_path', 'is_active', 'created_by', 'business_id', 'updated_at']
                    );
                }

                if (!$hasIsPublic || $legacyIds === []) {
                    return;
                }

                $inventoryIdByLegacy = DB::table('inventory_items')
                    ->whereIn('legacy_product_id', $legacyIds)
                    ->pluck('id', 'legacy_product_id');

                $onlineRows = [];

                foreach ($products as $product) {
                    if (!(bool) ($product->is_public ?? false)) {
                        continue;
                    }

                    $legacyProductId = (int) $product->id;

                    $onlineRows[] = [
                        'legacy_product_id' => $legacyProductId,
                        'inventory_item_id' => $inventoryIdByLegacy[$legacyProductId] ?? null,
                        'name' => (string) $product->name,
                        'sku' => $product->sku ? (string) $product->sku : null,
                        'category' => (string) ($product->category ?: 'General'),
                        'short_description' => null,
                        'stock' => (int) ($product->stock ?? 0),
                        'price' => (float) ($product->price ?? 0),
                        'image_path' => $product->image_path,
                        'is_active' => (bool) ($product->is_active ?? true),
                        'is_published' => true,
                        'sort_order' => 0,
                        'created_by' => $hasCreatedBy ? ($product->created_by ?? null) : null,
                        'business_id' => $hasBusinessId ? ($product->business_id ?? null) : null,
                        'created_at' => $product->created_at ?? $now,
                        'updated_at' => $product->updated_at ?? $now,
                    ];
                }

                if ($onlineRows !== []) {
                    DB::table('online_products')->upsert(
                        $onlineRows,
                        ['legacy_product_id'],
                        ['inventory_item_id', 'name', 'sku', 'category', 'stock', 'price', 'image_path', 'is_active', 'is_published', 'sort_order', 'created_by', 'business_id', 'updated_at']
                    );
                }
            }, column: 'id');
    }
};
