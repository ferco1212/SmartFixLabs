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

        if (DB::connection()->getDriverName() !== 'sqlsrv') {
            return;
        }

        $this->dropIndexIfExists('online_products', 'online_products_legacy_product_id_unique');
        $this->dropIndexIfExists('inventory_items', 'inventory_items_legacy_product_id_unique');

        DB::statement(
            'CREATE UNIQUE INDEX [online_products_legacy_product_id_unique] ON [online_products] ([legacy_product_id]) WHERE [legacy_product_id] IS NOT NULL'
        );
        DB::statement(
            'CREATE UNIQUE INDEX [inventory_items_legacy_product_id_unique] ON [inventory_items] ([legacy_product_id]) WHERE [legacy_product_id] IS NOT NULL'
        );
    }

    public function down(): void
    {
        if (!Schema::hasTable('inventory_items') || !Schema::hasTable('online_products')) {
            return;
        }

        if (DB::connection()->getDriverName() !== 'sqlsrv') {
            return;
        }

        $this->dropIndexIfExists('online_products', 'online_products_legacy_product_id_unique');
        $this->dropIndexIfExists('inventory_items', 'inventory_items_legacy_product_id_unique');

        DB::statement('CREATE UNIQUE INDEX [online_products_legacy_product_id_unique] ON [online_products] ([legacy_product_id])');
        DB::statement('CREATE UNIQUE INDEX [inventory_items_legacy_product_id_unique] ON [inventory_items] ([legacy_product_id])');
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        DB::statement(sprintf(
            "IF EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'%s' AND object_id = OBJECT_ID(N'%s')) DROP INDEX [%s] ON [%s]",
            $indexName,
            $table,
            $indexName,
            $table
        ));
    }
};
