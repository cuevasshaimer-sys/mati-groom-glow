<?php

class AuthController
{
    private PDO $db;

    public function __construct(PDO $pdo)
    {
        $this->db = $pdo;
    }

    public function register($name, $email, $phone, $password, $role): bool|string
    {
        if (
            !is_string($name) || !is_string($email) || !is_string($phone)
            || !is_string($password) || !is_string($role)
        ) {
            return 'Invalid registration details.';
        }

        $allowedRoles = ['customer', 'owner'];
        $name = trim((string) $name);
        $email = strtolower(trim((string) $email));
        $phone = trim((string) $phone);

        if (!in_array($role, $allowedRoles, true)) {
            return "Invalid account type.";
        }

        if ($name === '' || strlen($name) > 100) {
            return "Name must be between 1 and 100 characters.";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return "Invalid email address.";
        }

        if (strlen($email) > 150) {
            return "Email address is too long.";
        }

        if (strlen((string) $password) < 8 || strlen((string) $password) > 4096) {
            return "Password must be at least 8 characters.";
        }

        $check = $this->db->prepare(
            "SELECT id FROM users WHERE email = ?"
        );
        $check->execute([$email]);

        if ($check->fetch()) {
            return "Email is already registered.";
        }

        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO users
                (name, email, phone, password, role)
                VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $name,
                $email,
                $phone ?: null,
                $hashedPassword,
                $role,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return "Email is already registered.";
            }

            throw $e;
        }

        return true;
    }

    public function login($email, $password): bool
    {
        if (!is_string($email) || !is_string($password)) {
            return false;
        }

        $email = strtolower(trim((string) $email));

        $stmt = $this->db->prepare(
            "SELECT id, name, email, password, role
             FROM users WHERE email = ?"
        );

        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify(
            $password,
            $user['password']
        )) {
            return false;
        }

        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $update = $this->db->prepare(
                'UPDATE users SET password = ? WHERE id = ?'
            );
            $update->execute([
                password_hash($password, PASSWORD_DEFAULT),
                $user['id'],
            ]);
        }

        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        unset($_SESSION['csrf_token']);
        csrf_token();

        return true;
    }
}
