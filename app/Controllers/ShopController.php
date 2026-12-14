<?php

require_once __DIR__ . '/../Models/Shop.php';

class ShopController
{
    private Shop $shop;

    public function __construct(PDO $db)
    {
        $this->shop = new Shop($db);
    }

    public function create($data)
    {
        return $this->shop->create($data);
    }

    public function allApproved()
    {
        return $this->shop->getApproved();
    }

    public function ownerShops($ownerId)
    {
        return $this->shop->getByOwner($ownerId);
    }

    public function find($id)
    {
        return $this->shop->findById($id);
    }
}
