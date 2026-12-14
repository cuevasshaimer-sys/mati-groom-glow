<?php

class NotificationService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function send($userId, $message)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO notifications (user_id, message)
             VALUES (?, ?)"
        );

        return $stmt->execute([$userId, $message]);
    }

    public function getNotifications($userId)
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM notifications
             WHERE user_id = ?
             ORDER BY created_at DESC"
        );

        $stmt->execute([$userId]);

        return $stmt->fetchAll();
    }

    public function markAsRead($id, $userId)
    {
        $stmt = $this->db->prepare(
            "UPDATE notifications
             SET is_read = 1
             WHERE id = ? AND user_id = ?"
        );

        return $stmt->execute([$id, $userId]);
    }
}
