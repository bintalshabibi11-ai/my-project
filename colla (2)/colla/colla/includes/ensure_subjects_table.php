<?php
declare(strict_types=1);

/**
 * If `subjects` is missing, create it (FK to users). No-op when table already exists.
 */
function ensure_subjects_table(PDO $pdo): void
{
    $db = $pdo->query('SELECT DATABASE()');
    $dbName = $db ? (string) $db->fetchColumn() : '';
    if ($dbName !== '') {
        try {
            $chk = $pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ? AND table_name = ?'
            );
            $chk->execute([$dbName, 'subjects']);
            if ((int) $chk->fetchColumn() > 0) {
                return;
            }
        } catch (Throwable $e) {
            /* No information_schema access — fall through to CREATE IF NOT EXISTS */
        }
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS subjects (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            code VARCHAR(40) NOT NULL DEFAULT \'\',
            title VARCHAR(200) NOT NULL,
            exam_date DATE NOT NULL,
            difficulty ENUM(\'easy\', \'medium\', \'hard\') NOT NULL DEFAULT \'medium\',
            notes TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_subjects_user_exam (user_id, exam_date),
            CONSTRAINT fk_subjects_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}
