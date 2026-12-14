<?php

return [
    'home' => 'index.php',
    'login' => 'login.php',
    'register' => 'register.php',
    'logout' => 'logout.php',

    'customer' => [
        'dashboard' => '../resources/views/customer/dashboard.php',
        'map' => '../resources/views/customer/map.php',
        'profile' => '../resources/views/customer/profile.php',
    ],

    'owner' => [
        'dashboard' => '../resources/views/owner/dashboard.php',
        'add_shop' => '../resources/views/owner/add-shop.php',
        'edit_shop' => '../resources/views/owner/edit-shop.php',
    ],

    'admin' => [
        'dashboard' => '../resources/views/admin/dashboard.php',
        'manage_users' => '../resources/views/admin/manage-users.php',
        'manage_shops' => '../resources/views/admin/manage-shops.php',
        'manage_services' => '../resources/views/admin/manage-services.php',
        'pending_shops' => '../resources/views/admin/pending-shops.php',
        'reports' => '../resources/views/admin/reports.php',
    ],
];
