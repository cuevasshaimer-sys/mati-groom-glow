<?php

class Service
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function create($data)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO services
            (shop_id, name, description, price, duration_minutes)
            VALUES (?, ?, ?, ?, ?)"
        );

        return $stmt->execute([
            $data['shop_id'],
            $data['service_name'],
            $data['description'],
            $data['price'],
            $data['duration_minutes']
        ]);
    }

    public function getByShop($shopId)
    {
        $stmt = $this->db->prepare(
            "SELECT services.*, services.name AS service_name
             FROM services
             WHERE shop_id = ?
             ORDER BY services.name"
        );

        $stmt->execute([$shopId]);

        return $stmt->fetchAll();
    }

    public function update($id, $data)
    {
        $stmt = $this->db->prepare(
            "UPDATE services
             SET name = ?, description = ?,
                 price = ?, duration_minutes = ?
             WHERE id = ?"
        );

        return $stmt->execute([
            $data['service_name'],
            $data['description'],
            $data['price'],
            $data['duration_minutes'],
            $id
        ]);
    }

    public function getAll(): array
    {
        return $this->db->query(
            'SELECT services.*, services.name AS service_name,
                    shops.name AS shop_name, shops.status AS shop_status
             FROM services
             JOIN shops ON services.shop_id = shops.id
             ORDER BY shops.name, services.name'
        )->fetchAll();
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare(
            "DELETE FROM services WHERE id = ?"
        );

        return $stmt->execute([$id]);
    }

    public function updateOwned(int $id, int $ownerId, array $data): bool
    {
        $check = $this->db->prepare(
            'SELECT services.id
             FROM services
             JOIN shops ON services.shop_id = shops.id
             WHERE services.id = ? AND shops.owner_id = ?'
        );
        $check->execute([$id, $ownerId]);
        if (!$check->fetch()) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE services
             JOIN shops ON services.shop_id = shops.id
             SET services.name = ?, services.description = ?,
                 services.price = ?, services.duration_minutes = ?
             WHERE services.id = ? AND shops.owner_id = ?"
        );

        return $stmt->execute([
            $data['service_name'],
            $data['description'],
            $data['price'],
            $data['duration_minutes'],
            $id,
            $ownerId,
        ]);
    }

    public function deleteOwned(int $id, int $ownerId): bool
    {
        $stmt = $this->db->prepare(
            "DELETE services FROM services
             JOIN shops ON services.shop_id = shops.id
             WHERE services.id = ? AND shops.owner_id = ?"
        );

        $stmt->execute([$id, $ownerId]);

        return $stmt->rowCount() > 0;
    }
}
