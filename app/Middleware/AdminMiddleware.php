<?php

require_once __DIR__ . '/AuthMiddleware.php';

class AdminMiddleware
{
    public static function check(bool $json = false): void
    {
        AuthMiddleware::requireRole('admin', $json);
    }
}
