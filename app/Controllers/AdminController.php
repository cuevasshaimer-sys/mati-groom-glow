<?php

require_once __DIR__ . '/../Models/Shop.php';
require_once __DIR__ . '/../Models/User.php';

class AdminController
{
    private Shop $shop;
    private User $user;

    public function __construct(PDO $db)
    {
        $this->shop = new Shop($db);
        $this->user = new User($db);
    }

    public function allShops()
    {
        return $this->shop->getAll();
    }

    public function approveShop($id)
    {
        return $this->shop->updateStatus($id, 'approved');
    }

    public function rejectShop($id)
    {
        return $this->shop->updateStatus($id, 'rejected');
    }

    public function allUsers()
    {
        return $this->user->getAll();
    }
}
