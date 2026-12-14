<?php

$navigation = [
    'customer' => [
        ['Find shops', 'customer/dashboard.php'],
        ['Shop map', 'customer/map.php'],
        ['My profile', 'customer/profile.php'],
        ['Change password', 'account/change-password.php'],
    ],
    'owner' => [
        ['Dashboard', 'owner/dashboard.php'],
        ['Register shop', 'owner/add-shop.php'],
        ['Change password', 'account/change-password.php'],
    ],
    'admin' => [
        ['Dashboard', 'admin/dashboard.php'],
        ['Manage accounts', 'admin/manage-users.php'],
        ['Manage shops', 'admin/manage-shops.php'],
        ['Manage services', 'admin/manage-services.php'],
        ['Pending Shops', 'admin/pending-shops.php'],
        ['Reports', 'admin/reports.php'],
        ['Change password', 'account/change-password.php'],
    ],
];

$navRole = $_SESSION['user_role'] ?? 'customer';
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<header class="site-header">
    <nav class="site-nav" aria-label="Main navigation">
        <a class="site-nav__brand" href="<?= e(PROJECT_URL) ?>/public/index.php">
            <span class="brand-mark" aria-hidden="true">M&amp;G</span>
            <span class="brand-copy">
                <strong>Mati Groom &amp; Glow</strong>
                <small>Style, discovered locally</small>
            </span>
        </a>
        <div class="site-nav__menu" id="siteNavMenu">
            <?php foreach ($navigation[$navRole] ?? $navigation['customer'] as [$label, $path]): ?>
                <a href="<?= e(PROJECT_URL) ?>/resources/views/<?= e($path) ?>"
                   <?= basename($path) === $currentPage ? 'aria-current="page"' : '' ?>>
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
            <form class="site-nav__logout" method="post" action="<?= e(PROJECT_URL) ?>/public/logout.php">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <button type="submit">Log out</button>
            </form>
        </div>
        <button
            class="site-nav__toggle"
            type="button"
            aria-label="Toggle navigation"
            aria-expanded="false"
            aria-controls="siteNavMenu"
            data-nav-toggle
        >
            <span></span><span></span><span></span>
        </button>
    </nav>
</header>
