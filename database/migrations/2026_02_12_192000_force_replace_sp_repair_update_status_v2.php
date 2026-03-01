<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $enableAdvancedObjects = filter_var((string) env('DB_ADVANCED_OBJECTS_ENABLED', false), FILTER_VALIDATE_BOOL);
        if (!$enableAdvancedObjects) {
            return;
        }

        $this->runSqlSafe('DROP PROCEDURE IF EXISTS sp_repair_update_status', 'drop sp_repair_update_status');

        $sql = <<<'SQL'
CREATE PROCEDURE sp_repair_update_status(
    IN p_ticket_id VARCHAR(64),
    IN p_business_id BIGINT,
    IN p_new_status VARCHAR(32),
    IN p_notes TEXT
)
BEGIN
    DECLARE v_exists INT DEFAULT 0;

    START TRANSACTION;

    SELECT COUNT(*) INTO v_exists
    FROM repairs
    WHERE ticket_id COLLATE utf8mb4_unicode_ci = p_ticket_id COLLATE utf8mb4_unicode_ci
      AND business_id = p_business_id;

    IF v_exists = 0 THEN
        ROLLBACK;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se encontro ticket para ese negocio.';
    ELSE
        UPDATE repairs
        SET
            status = p_new_status,
            technician_notes = COALESCE(p_notes, technician_notes),
            updated_at = NOW()
        WHERE ticket_id COLLATE utf8mb4_unicode_ci = p_ticket_id COLLATE utf8mb4_unicode_ci
          AND business_id = p_business_id;

        COMMIT;
        SELECT 1 AS affected_rows;
    END IF;
END
SQL;

        $this->runSqlSafe($sql, 'create sp_repair_update_status');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $this->runSqlSafe('DROP PROCEDURE IF EXISTS sp_repair_update_status', 'drop sp_repair_update_status');
    }

    private function runSqlSafe(string $sql, string $operation): void
    {
        try {
            DB::unprepared($sql);
        } catch (\Throwable $e) {
            Log::warning('Skipping advanced DB object operation', [
                'operation' => $operation,
                'error' => $e->getMessage(),
            ]);
        }
    }
};
