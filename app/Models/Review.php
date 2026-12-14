<?php

class Review
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function create($shopId, $userId, $rating, $comment)
    {
        if ($rating < 1 || $rating > 5) {
            return false;
        }

        $stmt = $this->db->prepare(
            "INSERT INTO reviews (shop_id, user_id, rating, comment)
             VALUES (?, ?, ?, ?)"
        );

        return $stmt->execute([
            $shopId,
            $userId,
            $rating,
            $comment
        ]);
    }

    public function getByShop($shopId)
    {
        $stmt = $this->db->prepare(
            "SELECT reviews.*, users.name
             FROM reviews
             JOIN users ON reviews.user_id = users.id
             WHERE reviews.shop_id = ?
             ORDER BY reviews.created_at DESC"
        );

        $stmt->execute([$shopId]);

        return $stmt->fetchAll();
    }

    public function getByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT reviews.*, shops.name AS shop_name
             FROM reviews
             JOIN shops ON reviews.shop_id = shops.id
             WHERE reviews.user_id = ?
             ORDER BY reviews.created_at DESC'
        );
        $stmt->execute([$userId]);

        return $stmt->fetchAll();
    }

    public function update(int $id, int $userId, int $rating, string $comment): bool
    {
        if ($rating < 1 || $rating > 5) {
            return false;
        }

        $check = $this->db->prepare(
            'SELECT id FROM reviews WHERE id = ? AND user_id = ?'
        );
        $check->execute([$id, $userId]);
        if (!$check->fetch()) {
            return false;
        }

        $stmt = $this->db->prepare(
            'UPDATE reviews SET rating = ?, comment = ?
             WHERE id = ? AND user_id = ?'
        );

        return $stmt->execute([$rating, $comment, $id, $userId]);
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM reviews WHERE id = ? AND user_id = ?'
        );

        $stmt->execute([$id, $userId]);

        return $stmt->rowCount() > 0;
    }
}
