<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        if (!Schema::hasTable('repairs') || !Schema::hasColumn('repairs', 'status')) {
            return;
        }

        DB::statement("
            DECLARE @sql NVARCHAR(MAX) = N'';
            SELECT @sql = @sql + N'ALTER TABLE [repairs] DROP CONSTRAINT [' + cc.name + N'];'
            FROM sys.check_constraints cc
            INNER JOIN sys.tables t ON t.object_id = cc.parent_object_id
            WHERE t.name = N'repairs'
              AND cc.definition LIKE N'%[status]%';

            IF (@sql <> N'')
            BEGIN
                EXEC sp_executesql @sql;
            END
        ");

        DB::statement("
            IF NOT EXISTS (
                SELECT 1
                FROM sys.check_constraints
                WHERE name = N'repairs_status_allowed_check'
                  AND parent_object_id = OBJECT_ID(N'repairs')
            )
            BEGIN
                ALTER TABLE [repairs]
                ADD CONSTRAINT [repairs_status_allowed_check]
                CHECK ([status] IN (
                    'pending',
                    'diagnosing',
                    'repairing',
                    'diagnostic',
                    'in_progress',
                    'testing',
                    'ready',
                    'delivered',
                    'cancelled'
                ));
            END
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlsrv') {
            return;
        }

        if (!Schema::hasTable('repairs')) {
            return;
        }

        DB::statement("
            IF EXISTS (
                SELECT 1
                FROM sys.check_constraints
                WHERE name = N'repairs_status_allowed_check'
                  AND parent_object_id = OBJECT_ID(N'repairs')
            )
            BEGIN
                ALTER TABLE [repairs] DROP CONSTRAINT [repairs_status_allowed_check];
            END
        ");
    }
};

