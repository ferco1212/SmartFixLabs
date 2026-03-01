<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->index(['parent_id', 'status', 'role'], 'idx_users_parent_status_role');
        });

        Schema::table('licenses', function (Blueprint $table) {
            $table->index(['status', 'type'], 'idx_licenses_status_type');
            $table->index(['redeemed_by', 'status'], 'idx_licenses_redeemed_status');
        });

        Schema::table('repairs', function (Blueprint $table) {
            $table->index(['business_id', 'status', 'created_at'], 'idx_repairs_business_status_created');
            $table->index(['business_id', 'priority'], 'idx_repairs_business_priority');
            $table->index(['technician_id', 'status'], 'idx_repairs_technician_status');
            $table->index(['business_id', 'created_by'], 'idx_repairs_business_creator');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index(['is_active', 'stock'], 'idx_products_active_stock');
        });

        Schema::table('quotes', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'idx_quotes_status_created');
        });

        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $enableAdvancedObjects = filter_var((string) env('DB_ADVANCED_OBJECTS_ENABLED', false), FILTER_VALIDATE_BOOL);
        if (!$enableAdvancedObjects) {
            return;
        }

        $this->runSqlSafe('DROP VIEW IF EXISTS vw_repair_dashboard_metrics', 'drop vw_repair_dashboard_metrics');
        $this->runSqlSafe(<<<'SQL'
CREATE VIEW vw_repair_dashboard_metrics AS
SELECT
    r.business_id,
    DATE(r.created_at) AS metric_date,
    COUNT(*) AS total_repairs,
    SUM(CASE WHEN r.status IN ('pending', 'diagnostic') THEN 1 ELSE 0 END) AS waiting_repairs,
    SUM(CASE WHEN r.status IN ('in_progress', 'testing') THEN 1 ELSE 0 END) AS active_repairs,
    SUM(CASE WHEN r.status IN ('ready', 'delivered') THEN 1 ELSE 0 END) AS ready_repairs,
    COALESCE(SUM(r.advance_payment), 0) AS advance_total,
    COALESCE(SUM(COALESCE(r.final_cost, 0)), 0) AS final_total
FROM repairs r
GROUP BY r.business_id, DATE(r.created_at)
SQL, 'create vw_repair_dashboard_metrics');

        $this->runSqlSafe('DROP FUNCTION IF EXISTS fn_license_expires_at', 'drop fn_license_expires_at');
        $this->runSqlSafe(<<<'SQL'
CREATE FUNCTION fn_license_expires_at(p_redeemed_at DATETIME, p_duration_days INT)
RETURNS DATETIME
DETERMINISTIC
RETURN IF(p_redeemed_at IS NULL, NULL, DATE_ADD(p_redeemed_at, INTERVAL p_duration_days DAY))
SQL, 'create fn_license_expires_at');

        $this->runSqlSafe('DROP TRIGGER IF EXISTS trg_repairs_bi_set_business', 'drop trg_repairs_bi_set_business');
        $this->runSqlSafe(<<<'SQL'
CREATE TRIGGER trg_repairs_bi_set_business
BEFORE INSERT ON repairs
FOR EACH ROW
SET NEW.business_id = COALESCE(
    NEW.business_id,
    (SELECT COALESCE(u.parent_id, u.id) FROM users u WHERE u.id = NEW.created_by)
)
SQL, 'create trg_repairs_bi_set_business');

        $this->runSqlSafe('DROP TRIGGER IF EXISTS trg_repairs_bu_set_completed_at', 'drop trg_repairs_bu_set_completed_at');
        $this->runSqlSafe(<<<'SQL'
CREATE TRIGGER trg_repairs_bu_set_completed_at
BEFORE UPDATE ON repairs
FOR EACH ROW
SET NEW.completed_at = IF(
    NEW.status = 'delivered' AND OLD.status <> 'delivered',
    COALESCE(NEW.completed_at, NOW()),
    IF(NEW.status <> 'delivered', NULL, NEW.completed_at)
)
SQL, 'create trg_repairs_bu_set_completed_at');

        $this->runSqlSafe('DROP TRIGGER IF EXISTS trg_licenses_au_sync_user', 'drop trg_licenses_au_sync_user');
        $this->runSqlSafe(<<<'SQL'
CREATE TRIGGER trg_licenses_au_sync_user
AFTER UPDATE ON licenses
FOR EACH ROW
UPDATE users u
SET
    u.license_type = NEW.type,
    u.license_expires_at = fn_license_expires_at(NEW.redeemed_at, NEW.duration_days),
    u.updated_at = NOW()
WHERE u.id = NEW.redeemed_by AND NEW.redeemed_by IS NOT NULL
SQL, 'create trg_licenses_au_sync_user');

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
    WHERE ticket_id = p_ticket_id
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
    WHERE `key` = p_license_key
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
          AND l.`key` = p_license_key;

        COMMIT;

        SELECT l.id, l.`key`, l.type, l.redeemed_at, l.duration_days
        FROM licenses l
        WHERE l.`key` = p_license_key;
    END IF;
END
SQL, 'create sp_claim_license');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            $this->runSqlSafe('DROP PROCEDURE IF EXISTS sp_claim_license', 'drop sp_claim_license');
            $this->runSqlSafe('DROP PROCEDURE IF EXISTS sp_repair_update_status', 'drop sp_repair_update_status');
            $this->runSqlSafe('DROP TRIGGER IF EXISTS trg_licenses_au_sync_user', 'drop trg_licenses_au_sync_user');
            $this->runSqlSafe('DROP TRIGGER IF EXISTS trg_repairs_bu_set_completed_at', 'drop trg_repairs_bu_set_completed_at');
            $this->runSqlSafe('DROP TRIGGER IF EXISTS trg_repairs_bi_set_business', 'drop trg_repairs_bi_set_business');
            $this->runSqlSafe('DROP FUNCTION IF EXISTS fn_license_expires_at', 'drop fn_license_expires_at');
            $this->runSqlSafe('DROP VIEW IF EXISTS vw_repair_dashboard_metrics', 'drop vw_repair_dashboard_metrics');
        }

        Schema::table('quotes', function (Blueprint $table) {
            $table->dropIndex('idx_quotes_status_created');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_active_stock');
        });

        Schema::table('repairs', function (Blueprint $table) {
            $table->dropIndex('idx_repairs_business_status_created');
            $table->dropIndex('idx_repairs_business_priority');
            $table->dropIndex('idx_repairs_technician_status');
            $table->dropIndex('idx_repairs_business_creator');
        });

        Schema::table('licenses', function (Blueprint $table) {
            $table->dropIndex('idx_licenses_status_type');
            $table->dropIndex('idx_licenses_redeemed_status');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_parent_status_role');
        });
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
