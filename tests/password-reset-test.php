<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/Services/PasswordResetService.php';

$service = new PasswordResetService($pdo);
$email = 'password-reset-test-' . bin2hex(random_bytes(8)) . '@example.test';
$userId = null;
$failures = [];

try {
    $insertUser = $pdo->prepare(
        'INSERT INTO users (name, email, password, role)
         VALUES (?, ?, ?, ?)'
    );
    $insertUser->execute([
        'Password Reset Test',
        $email,
        password_hash('initial-test-password', PASSWORD_DEFAULT),
        'customer',
    ]);
    $userId = (int) $pdo->lastInsertId();

    $token = bin2hex(random_bytes(32));
    $insertToken = $pdo->prepare(
        'INSERT INTO password_resets (user_id, token_hash, expires_at)
         VALUES (?, ?, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 10 MINUTE))'
    );
    $insertToken->execute([$userId, hash('sha256', $token)]);

    $storedHash = $pdo->prepare(
        'SELECT token_hash FROM password_resets WHERE user_id = ?'
    );
    $storedHash->execute([$userId]);

    if (
        !$service->isTokenUsable($token)
        || $storedHash->fetchColumn() !== hash('sha256', $token)
    ) {
        $failures[] = 'valid reset tokens are stored as hashes';
    }

    $newPassword = 'new-test-password-2026';
    if (!$service->resetPassword($token, $newPassword)) {
        $failures[] = 'a valid token changes the account password';
    } else {
        $passwordQuery = $pdo->prepare('SELECT password FROM users WHERE id = ?');
        $passwordQuery->execute([$userId]);
        if (!password_verify($newPassword, (string) $passwordQuery->fetchColumn())) {
            $failures[] = 'the new password is stored as a password hash';
        }
    }

    if ($service->isTokenUsable($token) || $service->resetPassword($token, $newPassword)) {
        $failures[] = 'a reset token cannot be reused';
    }

    $expiredToken = bin2hex(random_bytes(32));
    $insertExpiredToken = $pdo->prepare(
        'INSERT INTO password_resets (user_id, token_hash, expires_at)
         VALUES (?, ?, DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 1 SECOND))'
    );
    $insertExpiredToken->execute([$userId, hash('sha256', $expiredToken)]);
    if ($service->isTokenUsable($expiredToken) || $service->resetPassword($expiredToken, $newPassword)) {
        $failures[] = 'expired reset tokens are rejected';
    }
} finally {
    if ($userId !== null) {
        $cleanup = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $cleanup->execute([$userId]);
    }
}

if ($failures) {
    foreach ($failures as $failure) {
        fwrite(STDERR, 'FAIL: ' . $failure . PHP_EOL);
    }
    exit(1);
}

echo 'Password reset checks passed.' . PHP_EOL;
