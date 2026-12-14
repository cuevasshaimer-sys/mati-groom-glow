<?php

require_once __DIR__ . '/AuthMiddleware.php';

class OwnerMiddleware
{
    public static function check(bool $json = false): void
    {
        AuthMiddleware::requireRole('owner', $json);
    }
}
