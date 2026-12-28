<?php

require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/../database/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = trim($_POST['password'] ?? '');

if ($email === '' || $password === '') {
    $_SESSION['auth_error'] = 'Email dan password wajib diisi.';
    header('Location: ../login.php');
    exit;
}

$query = 'SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1';
$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    $_SESSION['auth_error'] = 'Terjadi kesalahan pada server. Silakan coba lagi.';
    header('Location: ../login.php');
    exit;
}

mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);
mysqli_close($conn);

if ($user && password_verify($password, $user['password'])) {
    session_regenerate_id(true);

    $role = $user['role'] ?: 'customer';

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $role;

    redirectByRole($role, '../');
}

$_SESSION['old_email'] = $email;
$_SESSION['auth_error'] = 'Email atau password yang Anda masukkan salah.';
header('Location: ../login.php');
exit;
