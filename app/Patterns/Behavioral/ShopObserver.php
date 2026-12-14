<?php

interface ShopObserver
{
    public function update(int $shopId, string $status): void;
}
