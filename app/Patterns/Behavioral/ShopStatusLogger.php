<?php

require_once __DIR__ . '/ShopObserver.php';

class ShopStatusLogger implements ShopObserver
{
    public function update(int $shopId, string $status): void
    {
        $directory = __DIR__ . '/../../../storage/logs/';

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $message = date('Y-m-d H:i:s')
            . " - Shop ID: $shopId - Status: $status"
            . PHP_EOL;

        $written = file_put_contents(
            $directory . 'shop.log',
            $message,
            FILE_APPEND | LOCK_EX
        );

        if ($written === false) {
            throw new RuntimeException('Unable to write the shop status log.');
        }
    }
}
