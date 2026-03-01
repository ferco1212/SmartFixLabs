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
        $this->runSqlSafe(<<<'SQL'
CREATE PROCEDURE sp_repair_update_status(
    IN p_ticket_id VARCHAR(64),
    IN p_business_id BIGINT,
    IN p_new_status VARCHAR(32),
    IN p_notes TEXT
)
BEGIN
    DECLARE v_rows INT DEFAULT 0;

    START TRANSACTION;

    UPDATE repairs
    SET
        status = p_new_status,
        technician_notes = COALESCE(p_notes, technician_notes),
        updated_at = NOW()
    WHERE ticket_id COLLATE utf8mb4_unicode_ci = p_ticket_id COLLATE utf8mb4_unicode_ci
      AND business_id = p_business_id;

    SET v_rows = ROW_COUNT();

    IF v_rows = 0 THEN
        ROLLBACK;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se encontro ticket para ese negocio.';
    ELSE
        COMMIT;
        SELECT v_rows AS affected_rows;
    END IF;
END
SQL, 'create sp_repair_update_status');

        $this->runSqlSafe('DROP PROCEDURE IF EXISTS sp_claim_license', 'drop sp_claim_license');
        $this->runSqlSafe(<<<'SQL'
CREATE PROCEDURE sp_claim_license(
    IN p_license_key VARCHAR(64),
    IN p_user_id BIGINT
)
BEGIN
    DECLARE v_rows INT DEFAULT 0;

    START TRANSACTION;

    UPDATE licenses
    SET
        status = 'redeemed',
        redeemed_by = p_user_id,
        redeemed_at = NOW(),
        updated_at = NOW()
    WHERE `key` COLLATE utf8mb4_unicode_ci = p_license_key COLLATE utf8mb4_unicode_ci
      AND status = 'active'
      AND redeemed_at IS NULL;

    SET v_rows = ROW_COUNT();

    IF v_rows = 0 THEN
        ROLLBACK;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Licencia invalida o ya canjeada.';
    ELSE
        UPDATE users u
        JOIN licenses l ON l.redeemed_by = u.id
        SET
            u.license_type = l.type,
            u.license_expires_at = fn_license_expires_at(l.redeemed_at, l.duration_days),
            u.updated_at = NOW()
        WHERE u.id = p_user_id
          AND l.`key` COLLATE utf8mb4_unicode_ci = p_license_key COLLATE utf8mb4_unicode_ci;

        COMMIT;

        SELECT l.id, l.`key`, l.type, l.redeemed_at, l.duration_days
        FROM licenses l
        WHERE l.`key` COLLATE utf8mb4_unicode_ci = p_license_key COLLATE utf8mb4_unicode_ci;
    END IF;
END
SQL, 'create sp_claim_license');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $this->runSqlSafe('DROP PROCEDURE IF EXISTS sp_claim_license', 'drop sp_claim_license');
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
