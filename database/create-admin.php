<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';

$adminCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'admin'"
)->fetchColumn();

if ($adminCount > 0) {
    fwrite(STDERR, "An administrator account already exists." . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, 'Administrator name: ');
$name = trim((string) fgets(STDIN));
fwrite(STDOUT, 'Administrator email: ');
$email = strtolower(trim((string) fgets(STDIN)));
$password = getenv('MGM_ADMIN_PASSWORD');

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Enter a name and a valid email address." . PHP_EOL);
    exit(1);
}

if (!is_string($password) || strlen($password) < 12) {
    fwrite(STDERR, "Set MGM_ADMIN_PASSWORD to a password of at least 12 characters, then retry." . PHP_EOL);
    exit(1);
}

$stmt = $pdo->prepare(
    "INSERT INTO users (name, email, password, role)
     VALUES (?, ?, ?, 'admin')"
);
$stmt->execute([
    $name,
    $email,
    password_hash($password, PASSWORD_DEFAULT),
]);

fwrite(STDOUT, "Administrator account created." . PHP_EOL);
