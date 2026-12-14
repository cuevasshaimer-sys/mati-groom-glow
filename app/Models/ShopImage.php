<?php

class ShopImage
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function create($shopId, $imagePath)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO shop_images (shop_id, image_path)
             VALUES (?, ?)"
        );

        return $stmt->execute([$shopId, $imagePath]);
    }

    public function getByShop($shopId)
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM shop_images WHERE shop_id = ?"
        );

        $stmt->execute([$shopId]);

        return $stmt->fetchAll();
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare(
            "DELETE FROM shop_images WHERE id = ?"
        );

        return $stmt->execute([$id]);
    }
}
