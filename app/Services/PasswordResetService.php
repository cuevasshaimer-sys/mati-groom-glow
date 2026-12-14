<?php

final class PasswordResetService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function requestResetLink(string $email): void
    {
        $mailFrom = getenv('MGM_MAIL_FROM');
        if ($mailFrom === false || trim($mailFrom) === '') {
            $mailFrom = (string) ini_get('sendmail_from');
        }

        if (!filter_var($mailFrom, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException(
                'Set MGM_MAIL_FROM or PHP sendmail_from to a valid sender address.'
            );
        }

        $email = strtolower(trim($email));
        $userQuery = $this->db->prepare(
            'SELECT id, name, email FROM users WHERE email = ? LIMIT 1'
        );
        $userQuery->execute([$email]);
        $user = $userQuery->fetch();
        if (!$user) {
            return;
        }

        $recentRequest = $this->db->prepare(
            'SELECT user_id
             FROM password_resets
             WHERE user_id = ?
               AND created_at > DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 1 MINUTE)'
        );
        $recentRequest->execute([$user['id']]);
        if ($recentRequest->fetchColumn() !== false) {
            return;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $saveToken = $this->db->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at)
             VALUES (?, ?, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 1 HOUR))
             ON DUPLICATE KEY UPDATE
                token_hash = VALUES(token_hash),
                expires_at = VALUES(expires_at),
                created_at = CURRENT_TIMESTAMP'
        );
        $saveToken->execute([$user['id'], $tokenHash]);

        $resetUrl = APP_URL . '/reset-password.php?token=' . rawurlencode($token);
        $subject = '=?UTF-8?B?' . base64_encode(APP_NAME . ' password reset') . '?=';
        $body = "Hello {$user['name']},\n\n"
            . "Use the link below to reset your Mati Groom & Glow password. "
            . "This link expires in one hour and can only be used once.\n\n"
            . $resetUrl
            . "\n\nIf you did not request this, you can ignore this email.";
        $headers = [
            'From: ' . APP_NAME . ' <' . trim($mailFrom) . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
        ];

        if (!mail($user['email'], $subject, $body, implode("\r\n", $headers))) {
            $expireToken = $this->db->prepare(
                'UPDATE password_resets
                 SET expires_at = CURRENT_TIMESTAMP
                 WHERE user_id = ? AND token_hash = ?'
            );
            $expireToken->execute([$user['id'], $tokenHash]);
            error_log('Password reset email delivery failed for user id ' . (int) $user['id'] . '.');
        }
    }

    public function isTokenUsable(string $token): bool
    {
        if (!$this->hasValidTokenFormat($token)) {
            return false;
        }

        $stmt = $this->db->prepare(
            'SELECT user_id
             FROM password_resets
             WHERE token_hash = ? AND expires_at > CURRENT_TIMESTAMP
             LIMIT 1'
        );
        $stmt->execute([hash('sha256', $token)]);

        return $stmt->fetchColumn() !== false;
    }

    public function resetPassword(string $token, string $password): bool
    {
        if (
            !$this->hasValidTokenFormat($token)
            || strlen($password) < 8
            || strlen($password) > 4096
        ) {
            return false;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $tokenHash = hash('sha256', $token);

        $this->db->beginTransaction();
        try {
            $findToken = $this->db->prepare(
                'SELECT user_id
                 FROM password_resets
                 WHERE token_hash = ? AND expires_at > CURRENT_TIMESTAMP
                 FOR UPDATE'
            );
            $findToken->execute([$tokenHash]);
            $userId = $findToken->fetchColumn();
            if ($userId === false) {
                $this->db->rollBack();
                return false;
            }

            $updatePassword = $this->db->prepare(
                'UPDATE users SET password = ? WHERE id = ?'
            );
            $updatePassword->execute([$passwordHash, $userId]);

            $deleteToken = $this->db->prepare(
                'DELETE FROM password_resets WHERE user_id = ?'
            );
            $deleteToken->execute([$userId]);
            $this->db->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function hasValidTokenFormat(string $token): bool
    {
        return preg_match('/\A[a-f0-9]{64}\z/', $token) === 1;
    }
}
