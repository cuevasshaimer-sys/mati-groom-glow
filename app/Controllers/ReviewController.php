<?php

require_once __DIR__ . '/../Models/Review.php';

class ReviewController
{
    private Review $review;

    public function __construct(PDO $db)
    {
        $this->review = new Review($db);
    }

    public function add($shopId, $userId, $rating, $comment)
    {
        return $this->review->create(
            $shopId,
            $userId,
            $rating,
            $comment
        );
    }

    public function listByShop($shopId)
    {
        return $this->review->getByShop($shopId);
    }
}
