<?php
declare(strict_types=1);

/**
 * Create study_time_logs and plan_slot_overrides if missing (matches sql/schema.sql).
 */
function ensure_planner_extras_tables(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS study_time_logs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            log_date DATE NOT NULL,
            subject_id INT UNSIGNED NULL,
            hours DECIMAL(4,2) NOT NULL,
            notes VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_stl_user_date (user_id, log_date),
            CONSTRAINT fk_stl_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
            CONSTRAINT fk_stl_subject FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS plan_slot_overrides (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            slot_date DATE NOT NULL,
            subject_id INT UNSIGNED NOT NULL,
            hours DECIMAL(4,2) NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_plan_slot (user_id, slot_date, subject_id),
            INDEX idx_pso_user_date (user_id, slot_date),
            CONSTRAINT fk_pso_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
            CONSTRAINT fk_pso_subject FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}
