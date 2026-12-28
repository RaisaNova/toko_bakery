<?php
require_once __DIR__ . '/../auth/auth_helper.php';
requireRole('admin', '../');
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/dashboard_data.php';
require_once __DIR__ . '/order_helper.php';

$adminId = (int) ($_SESSION['user_id'] ?? 0);
$userName = $_SESSION['user_name'] ?? 'Admin';
$userEmail = $_SESSION['user_email'] ?? '';

$flashSuccess = $_SESSION['admin_flash_success'] ?? ($_SESSION['flash_success'] ?? null);
$flashError = $_SESSION['admin_flash_error'] ?? null;
unset($_SESSION['admin_flash_success'], $_SESSION['admin_flash_error'], $_SESSION['flash_success']);

$roleType = 'admin';
$navItems = [
    [
        'key' => 'reports',
        'href' => 'admin_reports.php',
        'icon' => 'fa-solid fa-chart-line',
        'label' => 'Laporan Keuangan',
    ],
    [
        'key' => 'products',
        'href' => 'dashboard_admin.php',
        'icon' => 'fa-solid fa-bread-slice',
        'label' => 'Kelola Produk',
    ],
    [
        'key' => 'categories',
        'href' => 'admin_categories.php',
        'icon' => 'fa-solid fa-tags',
        'label' => 'Kelola Kategori',
    ],
    [
        'key' => 'orders',
        'href' => 'admin_orders.php',
        'icon' => 'fa-solid fa-receipt',
        'label' => 'Kelola Transaksi',
    ],
    [
        'key' => 'users',
        'href' => 'admin_users.php',
        'icon' => 'fa-solid fa-users',
        'label' => 'Daftar Pengguna',
    ],
];
