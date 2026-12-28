<?php
require_once __DIR__ . '/../auth/auth_helper.php';
requireRole('admin', '../');
require_once __DIR__ . '/../database/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: create.php');
    exit;
}

// 1. Mengambil data dari form
$name = trim($_POST['name'] ?? '');
$price = trim($_POST['price'] ?? '');
$description = trim($_POST['description'] ?? '');
$categoryRaw = trim($_POST['category'] ?? '');
$categoryId = ($categoryRaw !== '' && ctype_digit($categoryRaw)) ? (int) $categoryRaw : null;

// 2. Validasi input
if (
    $name === '' ||
    $description === '' ||
    $price === '' ||
    !ctype_digit($price)
) {
    die('Data produk tidak valid.');
}

if ((int) $price > 9999999999) {
    die('Harga terlalu besar.');
}

// 3. Validasi gambar
if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    die('Gambar gagal diunggah.');
}

$file = $_FILES['image'];

if ($file['size'] > 2 * 1024 * 1024) {
    die('Ukuran gambar maksimal 2 MB.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);

$allowedTypes = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/avif' => 'avif',
];

if (!isset($allowedTypes[$mime])) {
    die('Format gambar tidak didukung.');
}

// 4. Membuat nama file unik
$extension = $allowedTypes[$mime];
$imageName = bin2hex(random_bytes(16)) . '.' . $extension;

$uploadDir = __DIR__ . '/../uploads/products/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$imagePath = 'uploads/products/' . $imageName;

if (!move_uploaded_file($file['tmp_name'], $uploadDir . $imageName)) {
    die('Gagal menyimpan gambar.');
}

// 5. Menyimpan data ke database
$query = 'INSERT INTO product (name, price, image, description, category_id)
          VALUES (?, ?, ?, ?, ?)';

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    unlink($uploadDir . $imageName);
    die('Query gagal disiapkan.');
}

$priceInt = (int) $price;
mysqli_stmt_bind_param(
    $stmt,
    'sissi',
    $name,
    $priceInt,
    $imagePath,
    $description,
    $categoryId
);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    $_SESSION['admin_flash_success'] = 'Produk "' . $name . '" berhasil ditambahkan.';
    header('Location: ../dashboard/dashboard_admin.php');
    exit;
}

unlink($uploadDir . $imageName);
mysqli_stmt_close($stmt);
die('Gagal menyimpan produk.');
