<?php

require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/../database/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../register.php');
    exit;
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

$_SESSION['old_name'] = $name;
$_SESSION['old_email'] = $email;

if ($name === '' || $email === '' || $password === '' || $confirmPassword === '') {
    $_SESSION['auth_error'] = 'Semua field wajib diisi.';
    header('Location: ../register.php');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['auth_error'] = 'Format email tidak valid.';
    header('Location: ../register.php');
    exit;
}

if (strlen($password) < 8) {
    $_SESSION['auth_error'] = 'Password minimal harus 8 karakter.';
    header('Location: ../register.php');
    exit;
}

if ($password !== $confirmPassword) {
    $_SESSION['auth_error'] = 'Password dan konfirmasi password tidak cocok.';
    header('Location: ../register.php');
    exit;
}

$hashPassword = password_hash($password, PASSWORD_DEFAULT);
$role = 'customer';

$query = 'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)';
$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    $_SESSION['auth_error'] = 'Terjadi kesalahan pada server. Silakan coba lagi.';
    header('Location: ../register.php');
    exit;
}

mysqli_stmt_bind_param($stmt, 'ssss', $name, $email, $hashPassword, $role);

try {
    if (mysqli_stmt_execute($stmt)) {
        $newUserId = (int) mysqli_insert_id($conn);

        mysqli_stmt_close($stmt);
        mysqli_close($conn);

        unset($_SESSION['old_name'], $_SESSION['old_email']);
        session_regenerate_id(true);

        $_SESSION['user_id'] = $newUserId;
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_role'] = $role;
        $_SESSION['flash_success'] = 'Selamat datang di Bake Borneo, ' . $name . '! Akun customer Anda berhasil dibuat.';

        redirectByRole($role, '../');
    }
} catch (mysqli_sql_exception $e) {
    mysqli_stmt_close($stmt);
    mysqli_close($conn);

    if ($e->getCode() === 1062) {
        $_SESSION['auth_error'] = 'Email sudah terdaftar. Silakan login atau gunakan email lain.';
    } else {
        $_SESSION['auth_error'] = 'Gagal mendaftarkan akun. Silakan coba lagi.';
    }

    header('Location: ../register.php');
    exit;
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

$_SESSION['auth_error'] = 'Gagal mendaftarkan akun.';
header('Location: ../register.php');
exit;
