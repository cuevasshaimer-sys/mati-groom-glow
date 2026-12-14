<?php

require_once __DIR__ . '/../Patterns/Behavioral/ShopObserver.php';
require_once __DIR__ . '/../Services/MatiCityBoundary.php';

class Shop
{
    private PDO $db;
    private array $observers = [];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function create($data)
    {
        $stmt = $this->db->prepare(
            "INSERT INTO shops
            (owner_id, category_id, name, description,
             address, barangay, phone, email, opening_time,
             closing_time, capacity, latitude, longitude)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        return $stmt->execute([
            $data['owner_id'],
            $data['category_id'],
            $data['shop_name'],
            $data['description'],
            $data['address'],
            $data['barangay'],
            $data['phone'],
            $data['email'],
            $data['opening_time'],
            $data['closing_time'],
            $data['capacity'],
            $data['latitude'],
            $data['longitude']
        ]);
    }

    public function update(int $id, int $ownerId, array $data): bool
    {
        $check = $this->db->prepare(
            'SELECT id FROM shops WHERE id = ? AND owner_id = ?'
        );
        $check->execute([$id, $ownerId]);
        if (!$check->fetch()) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE shops
             SET category_id = ?, name = ?, description = ?, address = ?,
                 barangay = ?, phone = ?, email = ?, opening_time = ?,
                 closing_time = ?, capacity = ?, latitude = ?, longitude = ?,
                 status = 'pending'
             WHERE id = ? AND owner_id = ?"
        );

        return $stmt->execute([
            $data['category_id'],
            $data['shop_name'],
            $data['description'],
            $data['address'],
            $data['barangay'],
            $data['phone'],
            $data['email'],
            $data['opening_time'],
            $data['closing_time'],
            $data['capacity'],
            $data['latitude'],
            $data['longitude'],
            $id,
            $ownerId,
        ]);
    }

    public function getApproved(array $filters = [])
    {
        $sql = "SELECT shops.id, shops.category_id,
                       shops.name AS shop_name, shops.description,
                       shops.address, shops.barangay, shops.phone, shops.email,
                       shops.opening_time, shops.closing_time, shops.capacity,
                       shops.latitude, shops.longitude,
                       categories.name AS category_name,
                       (SELECT shop_images.image_path
                        FROM shop_images
                        WHERE shop_images.shop_id = shops.id
                        ORDER BY shop_images.id ASC
                        LIMIT 1) AS image_path,
                       (SELECT MIN(services.price)
                        FROM services
                        WHERE services.shop_id = shops.id) AS starting_price
             FROM shops
             JOIN categories ON shops.category_id = categories.id
             WHERE shops.status = 'approved'";
        $params = [];

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $sql .= " AND (shops.name LIKE :search_name
                       OR shops.address LIKE :search_address
                       OR shops.barangay LIKE :search_barangay)";
            $term = '%' . $search . '%';
            $params['search_name'] = $term;
            $params['search_address'] = $term;
            $params['search_barangay'] = $term;
        }

        $categoryId = filter_var(
            $filters['category_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        if ($categoryId !== false && $categoryId !== null && $categoryId > 0) {
            $sql .= ' AND shops.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }

        $sql .= ' ORDER BY shops.name ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getApprovedForMap(array $filters = []): array
    {
        $conditions = [
            "shops.status = 'approved'",
            "categories.slug IN ('barbershop', 'salon')",
        ];
        $params = [];

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $conditions[] = '(shops.name LIKE ?
                OR shops.address LIKE ?
                OR shops.barangay LIKE ?)';
            $term = '%' . $search . '%';
            array_push($params, $term, $term, $term);
        }

        $categoryId = filter_var(
            $filters['category_id'] ?? null,
            FILTER_VALIDATE_INT
        );
        if ($categoryId !== false && $categoryId !== null && $categoryId > 0) {
            $conditions[] = 'shops.category_id = ?';
            $params[] = $categoryId;
        }

        $where = implode(' AND ', $conditions);
        $stmt = $this->db->prepare(
            "SELECT shops.id, shops.category_id,
                    shops.name AS shop_name, shops.description,
                    shops.address, shops.barangay, shops.phone, shops.email,
                    shops.opening_time, shops.closing_time, shops.capacity,
                    shops.latitude, shops.longitude,
                    categories.name AS category_name,
                    (SELECT shop_images.image_path
                     FROM shop_images
                     WHERE shop_images.shop_id = shops.id
                     ORDER BY shop_images.id ASC
                     LIMIT 1) AS image_path,
                    (SELECT MIN(services.price)
                     FROM services
                     WHERE services.shop_id = shops.id) AS starting_price,
                    (SELECT AVG(reviews.rating)
                     FROM reviews
                     WHERE reviews.shop_id = shops.id) AS average_rating,
                    (SELECT COUNT(*)
                     FROM reviews
                     WHERE reviews.shop_id = shops.id) AS review_count
             FROM shops
             JOIN categories ON shops.category_id = categories.id
             WHERE {$where}
             ORDER BY shops.name ASC"
        );
        $stmt->execute($params);
        $approvedShops = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$approvedShops) {
            return [];
        }

        $shops = [];
        foreach ($approvedShops as $shop) {
            $latitude = $shop['latitude'];
            $longitude = $shop['longitude'];
            $hasLatitude = $latitude !== null && $latitude !== '';
            $hasLongitude = $longitude !== null && $longitude !== '';

            if (
                !$hasLatitude || !$hasLongitude
                || !is_numeric($latitude) || !is_numeric($longitude)
                || !MatiCityBoundary::contains((float) $latitude, (float) $longitude)
            ) {
                continue;
            }

            $shop['services'] = [];
            $shops[] = $shop;
        }

        if (!$shops) {
            return [];
        }

        $shopsById = [];
        foreach ($shops as $index => $shop) {
            $shopsById[(int) $shop['id']] = $index;
        }

        $serviceStmt = $this->db->prepare(
            "SELECT services.shop_id, services.name AS service_name,
                    services.description, services.price,
                    services.duration_minutes
             FROM services
             JOIN shops ON services.shop_id = shops.id
             JOIN categories ON shops.category_id = categories.id
             WHERE {$where}
             ORDER BY shops.name ASC, services.name ASC"
        );
        $serviceStmt->execute($params);
        foreach ($serviceStmt->fetchAll() as $service) {
            $shopId = (int) $service['shop_id'];
            if (!isset($shopsById[$shopId])) {
                continue;
            }

            $shops[$shopsById[$shopId]]['services'][] = [
                'name' => $service['service_name'],
                'description' => $service['description'],
                'price' => $service['price'],
                'duration_minutes' => (int) $service['duration_minutes'],
            ];
        }

        return $shops;
    }

    public function getByOwner($ownerId)
    {
        $stmt = $this->db->prepare(
            "SELECT shops.*, shops.name AS shop_name,
                    categories.name AS category_name
             FROM shops
             JOIN categories ON shops.category_id = categories.id
             WHERE shops.owner_id = ?
             ORDER BY shops.id DESC"
        );

        $stmt->execute([$ownerId]);

        return $stmt->fetchAll();
    }

    public function getAll()
    {
        return $this->db->query(
            "SELECT shops.*, shops.name AS shop_name,
                    categories.name AS category_name,
                    users.name AS owner_name
             FROM shops
             JOIN categories ON shops.category_id = categories.id
             JOIN users ON shops.owner_id = users.id
             ORDER BY shops.id DESC"
        )->fetchAll();
    }

    public function findById($id)
    {
        $stmt = $this->db->prepare(
            "SELECT shops.*, shops.name AS shop_name,
                    categories.name AS category_name
             FROM shops
             JOIN categories ON shops.category_id = categories.id
             WHERE shops.id = ?"
        );

        $stmt->execute([$id]);

        return $stmt->fetch();
    }

    public function updateStatus($id, $status)
    {
        if (!in_array($status, ['approved', 'rejected', 'pending'], true)) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE shops SET status = ? WHERE id = ?"
        );
        $updated = $stmt->execute([$status, $id]);

        if ($updated && $stmt->rowCount() > 0) {
            foreach ($this->observers as $observer) {
                $observer->update((int) $id, $status);
            }
        }

        return $updated;
    }

    public function updatePendingStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['approved', 'rejected'], true)) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE shops SET status = ? WHERE id = ? AND status = 'pending'"
        );
        $updated = $stmt->execute([$status, $id]);

        if ($updated && $stmt->rowCount() > 0) {
            foreach ($this->observers as $observer) {
                $observer->update($id, $status);
            }
        }

        return $updated && $stmt->rowCount() > 0;
    }

    public function attachObserver(ShopObserver $observer): void
    {
        $this->observers[] = $observer;
    }

    public function deleteOwned(int $id, int $ownerId): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM shops WHERE id = ? AND owner_id = ?'
        );

        $stmt->execute([$id, $ownerId]);

        return $stmt->rowCount() > 0;
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare(
            "DELETE FROM shops WHERE id = ?"
        );

        $stmt->execute([$id]);

        return $stmt->rowCount() > 0;
    }
}
