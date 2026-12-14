<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';

$columnsToAdd = [
    'users' => [
        'phone' => 'VARCHAR(30) DEFAULT NULL',
    ],
    'shops' => [
        'barangay' => 'VARCHAR(100) DEFAULT NULL',
        'email' => 'VARCHAR(150) DEFAULT NULL',
        'opening_time' => 'TIME DEFAULT NULL',
        'closing_time' => 'TIME DEFAULT NULL',
        'updated_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
    ],
    'reviews' => [
        'created_at' => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
    ],
];

foreach ($columnsToAdd as $table => $columns) {
    foreach ($columns as $column => $definition) {
        $check = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?'
        );
        $check->execute([$table, $column]);

        if ((int) $check->fetchColumn() === 0) {
            $pdo->exec(
                "ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}"
            );
            echo "Added {$table}.{$column}" . PHP_EOL;
        }
    }
}

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS password_resets (
        user_id INT NOT NULL,
        token_hash CHAR(64) NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id),
        UNIQUE KEY uq_password_resets_token_hash (token_hash),
        KEY ix_password_resets_expires_at (expires_at),
        CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id)
            REFERENCES users (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

echo 'Ensured password_resets table exists.' . PHP_EOL;
echo 'Database migration complete.' . PHP_EOL;
