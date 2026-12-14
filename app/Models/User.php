<?php

class User
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findById($id)
    {
        $stmt = $this->db->prepare(
            "SELECT id, name, email, phone, role, created_at
             FROM users WHERE id = ?"
        );
        $stmt->execute([$id]);

        return $stmt->fetch();
    }

    public function getAll()
    {
        return $this->db->query(
            "SELECT id, name, email, phone, role, created_at
             FROM users ORDER BY id DESC"
        )->fetchAll();
    }

    public function delete($id)
    {
        $this->db->beginTransaction();

        try {
            $shops = $this->db->prepare('DELETE FROM shops WHERE owner_id = ?');
            $shops->execute([$id]);

            $stmt = $this->db->prepare('DELETE FROM users WHERE id = ?');
            $deleted = $stmt->execute([$id]);
            $this->db->commit();

            return $deleted;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateProfile(int $id, array $data): bool|string
    {
        foreach (['name', 'email', 'phone'] as $field) {
            if (
                isset($data[$field])
                && !is_string($data[$field])
                && !is_numeric($data[$field])
            ) {
                return 'Invalid profile details.';
            }
        }

        $name = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $phone = trim((string) ($data['phone'] ?? ''));

        if ($name === '' || strlen($name) > 100) {
            return 'Enter a name of 1 to 100 characters.';
        }

        if (strlen($phone) > 30) {
            return 'Phone number must be 30 characters or fewer.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            return 'Enter a valid email address.';
        }

        $check = $this->db->prepare(
            'SELECT id FROM users WHERE email = ? AND id <> ?'
        );
        $check->execute([$email, $id]);

        if ($check->fetch()) {
            return 'That email address is already in use.';
        }

        $stmt = $this->db->prepare(
            'UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?'
        );
        $stmt->execute([$name, $email, $phone ?: null, $id]);

        $_SESSION['user_name'] = $name;

        return true;
    }

    public function changePassword(
        int $id,
        $currentPassword,
        $newPassword,
        $passwordConfirmation
    ): bool|string {
        if (
            !is_string($currentPassword)
            || !is_string($newPassword)
            || !is_string($passwordConfirmation)
        ) {
            return 'Enter your current password and a valid new password.';
        }

        if (strlen($newPassword) < 8 || strlen($newPassword) > 4096) {
            return 'New password must be between 8 and 4,096 characters.';
        }

        if (!hash_equals($newPassword, $passwordConfirmation)) {
            return 'New passwords do not match.';
        }

        $stmt = $this->db->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $storedHash = $stmt->fetchColumn();

        if (!is_string($storedHash) || !password_verify($currentPassword, $storedHash)) {
            return 'Current password is incorrect.';
        }

        if (password_verify($newPassword, $storedHash)) {
            return 'Choose a new password that differs from your current password.';
        }

        $update = $this->db->prepare('UPDATE users SET password = ? WHERE id = ?');
        $update->execute([
            password_hash($newPassword, PASSWORD_DEFAULT),
            $id,
        ]);

        return $update->rowCount() > 0;
    }

    public function updateRole(int $id, string $role): bool
    {
        if (!in_array($role, ['customer', 'owner', 'admin'], true)) {
            return false;
        }

        $stmt = $this->db->prepare('UPDATE users SET role = ? WHERE id = ?');

        return $stmt->execute([$role, $id]);
    }
}
