<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Redirects user to the dashboard matching their role.
 */
function redirectByRole(string $role, string $prefix = '../'): void
{
    if ($role === 'admin') {
        header('Location: ' . $prefix . 'dashboard/admin_reports.php');
        exit;
    }

    header('Location: ' . $prefix . 'dashboard/dashboard_user.php');
    exit;
}

/**
 * Ensures the request has an authenticated user session.
 */
function requireLogin(string $loginPath = '../login.php'): void
{
    if (empty($_SESSION['user_id'])) {
        $_SESSION['auth_error'] = 'Silakan login terlebih dahulu untuk mengakses dashboard.';
        header('Location: ' . $loginPath);
        exit;
    }
}

/**
 * Ensures the authenticated user matches the required role; otherwise redirects to their dashboard.
 */
function requireRole(string $expectedRole, string $prefix = '../'): void
{
    requireLogin($prefix . 'login.php');

    $currentRole = $_SESSION['user_role'] ?? 'customer';
    if ($currentRole !== $expectedRole) {
        redirectByRole($currentRole, $prefix);
    }
}
