<?php

class Category
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll()
    {
        return $this->db->query(
            "SELECT * FROM categories ORDER BY name ASC"
        )->fetchAll();
    }

    public function findById($id)
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM categories WHERE id = ?"
        );
        $stmt->execute([$id]);

        return $stmt->fetch();
    }
}
