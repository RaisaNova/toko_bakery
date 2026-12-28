<?php
require_once __DIR__ . '/../auth/auth_helper.php';
requireRole('customer', '../');
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/dashboard_data.php';
require_once __DIR__ . '/order_helper.php';

$userId = (int) ($_SESSION['user_id'] ?? 0);
$userName = $_SESSION['user_name'] ?? 'Customer';
$userEmail = $_SESSION['user_email'] ?? '';
$userRole = $_SESSION['user_role'] ?? 'customer';

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$roleType = 'customer';
$navItems = [
    [
        'key' => 'catalog',
        'href' => 'dashboard_user.php',
        'icon' => 'fa-solid fa-bread-slice',
        'label' => 'Menu Bakery',
    ],
    [
        'key' => 'cart',
        'href' => 'user_cart.php',
        'icon' => 'fa-solid fa-bag-shopping',
        'label' => 'Keranjang Saya',
    ],
    [
        'key' => 'orders',
        'href' => 'user_orders.php',
        'icon' => 'fa-solid fa-receipt',
        'label' => 'Riwayat Transaksi',
    ],
    [
        'key' => 'profile',
        'href' => 'user_profile.php',
        'icon' => 'fa-regular fa-user',
        'label' => 'Profil Akun',
    ],
];
