<?php
require_once __DIR__ . '/../auth/auth_helper.php';
requireRole('admin', '../');
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/order_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../dashboard/admin_reports.php');
    exit;
}

$action = $_POST['action'] ?? '';
$currentAdminId = (int) ($_SESSION['user_id'] ?? 0);

function redirectAdmin(string $type, string $message, string $page = 'dashboard_admin.php'): void
{
    $_SESSION['admin_flash_' . $type] = $message;
    header('Location: ../dashboard/' . $page);
    exit;
}

switch ($action) {
    case 'add_product': {
        $name = trim($_POST['name'] ?? '');
        $price = trim($_POST['price'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $categoryIdRaw = trim($_POST['category_id'] ?? '');
        $categoryId = ($categoryIdRaw !== '' && ctype_digit($categoryIdRaw)) ? (int) $categoryIdRaw : null;

        if ($name === '' || $description === '' || $price === '' || !ctype_digit($price)) {
            redirectAdmin('error', 'Data produk tidak valid. Pastikan nama, harga angka, dan deskripsi terisi.', 'dashboard_admin.php');
        }

        if ((int) $price > 9999999999) {
            redirectAdmin('error', 'Harga produk terlalu besar.', 'dashboard_admin.php');
        }

        if (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
            redirectAdmin('error', 'Gambar produk wajib diunggah.', 'dashboard_admin.php');
        }

        $upload = handleImageUpload($_FILES['image'], 'products');
        if (isset($upload['error'])) {
            redirectAdmin('error', $upload['error'], 'dashboard_admin.php');
        }

        $imagePath = $upload['path'];
        $priceInt = (int) $price;

        $stmt = mysqli_prepare($conn, 'INSERT INTO product (name, price, image, description, category_id) VALUES (?, ?, ?, ?, ?)');
        if (!$stmt) {
            deleteLocalUploadedFile($imagePath, 'products');
            redirectAdmin('error', 'Gagal menyiapkan query tambah produk.', 'dashboard_admin.php');
        }

        mysqli_stmt_bind_param($stmt, 'sissi', $name, $priceInt, $imagePath, $description, $categoryId);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            redirectAdmin('success', 'Produk "' . $name . '" berhasil ditambahkan.', 'dashboard_admin.php');
        }

        mysqli_stmt_close($stmt);
        deleteLocalUploadedFile($imagePath, 'products');
        redirectAdmin('error', 'Gagal menyimpan produk ke database.', 'dashboard_admin.php');
    }

    case 'edit_product': {
        $id = (int) ($_POST['product_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $price = trim($_POST['price'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $categoryIdRaw = trim($_POST['category_id'] ?? '');
        $categoryId = ($categoryIdRaw !== '' && ctype_digit($categoryIdRaw)) ? (int) $categoryIdRaw : null;

        if ($id <= 0 || $name === '' || $description === '' || $price === '' || !ctype_digit($price)) {
            redirectAdmin('error', 'Data perubahan produk tidak valid.', 'dashboard_admin.php');
        }

        $existingStmt = mysqli_prepare($conn, 'SELECT image FROM product WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($existingStmt, 'i', $id);
        mysqli_stmt_execute($existingStmt);
        $existingRes = mysqli_stmt_get_result($existingStmt);
        $existingProd = mysqli_fetch_assoc($existingRes);
        mysqli_stmt_close($existingStmt);

        if (!$existingProd) {
            redirectAdmin('error', 'Produk tidak ditemukan.', 'dashboard_admin.php');
        }

        $imagePath = $existingProd['image'];
        $newImageUploaded = false;

        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = handleImageUpload($_FILES['image'], 'products');
            if (isset($upload['error'])) {
                redirectAdmin('error', $upload['error'], 'dashboard_admin.php');
            }
            $imagePath = $upload['path'];
            $newImageUploaded = true;
        }

        $priceInt = (int) $price;
        $stmt = mysqli_prepare($conn, 'UPDATE product SET name = ?, price = ?, image = ?, description = ?, category_id = ? WHERE id = ?');
        if (!$stmt) {
            if ($newImageUploaded) {
                deleteLocalUploadedFile($imagePath, 'products');
            }
            redirectAdmin('error', 'Gagal menyiapkan query update produk.', 'dashboard_admin.php');
        }

        mysqli_stmt_bind_param($stmt, 'sissii', $name, $priceInt, $imagePath, $description, $categoryId, $id);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            if ($newImageUploaded) {
                deleteLocalUploadedFile($existingProd['image'], 'products');
            }
            redirectAdmin('success', 'Produk "' . $name . '" berhasil diperbarui.', 'dashboard_admin.php');
        }

        mysqli_stmt_close($stmt);
        if ($newImageUploaded) {
            deleteLocalUploadedFile($imagePath, 'products');
        }
        redirectAdmin('error', 'Gagal memperbarui produk.', 'dashboard_admin.php');
    }

    case 'delete_product': {
        $id = (int) ($_POST['product_id'] ?? 0);
        if ($id <= 0) {
            redirectAdmin('error', 'ID produk tidak valid.', 'dashboard_admin.php');
        }

        $existingStmt = mysqli_prepare($conn, 'SELECT image, name FROM product WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($existingStmt, 'i', $id);
        mysqli_stmt_execute($existingStmt);
        $existingProd = mysqli_fetch_assoc(mysqli_stmt_get_result($existingStmt));
        mysqli_stmt_close($existingStmt);

        if (!$existingProd) {
            redirectAdmin('error', 'Produk tidak ditemukan.', 'dashboard_admin.php');
        }

        $stmt = mysqli_prepare($conn, 'DELETE FROM product WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        $deleted = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($deleted) {
            deleteLocalUploadedFile($existingProd['image'], 'products');
            redirectAdmin('success', 'Produk "' . $existingProd['name'] . '" berhasil dihapus.', 'dashboard_admin.php');
        }

        redirectAdmin('error', 'Gagal menghapus produk.', 'dashboard_admin.php');
    }

    case 'add_category': {
        $catName = trim($_POST['category_name'] ?? '');

        if ($catName === '') {
            redirectAdmin('error', 'Nama kategori tidak boleh kosong.', 'admin_categories.php');
        }

        if (mb_strlen($catName) > 100) {
            $_SESSION['old_category_name'] = $catName;
            redirectAdmin('error', 'Nama kategori maksimal 100 karakter.', 'admin_categories.php');
        }

        $dupStmt = mysqli_prepare($conn, 'SELECT id FROM categories WHERE LOWER(name) = LOWER(?) LIMIT 1');
        mysqli_stmt_bind_param($dupStmt, 's', $catName);
        mysqli_stmt_execute($dupStmt);
        $dupExists = mysqli_fetch_assoc(mysqli_stmt_get_result($dupStmt));
        mysqli_stmt_close($dupStmt);

        if ($dupExists) {
            $_SESSION['old_category_name'] = $catName;
            redirectAdmin('error', 'Kategori "' . $catName . '" sudah ada.', 'admin_categories.php');
        }

        $stmt = mysqli_prepare($conn, 'INSERT INTO categories (name) VALUES (?)');
        mysqli_stmt_bind_param($stmt, 's', $catName);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            redirectAdmin('success', 'Kategori "' . $catName . '" berhasil ditambahkan.', 'admin_categories.php');
        }

        mysqli_stmt_close($stmt);
        $_SESSION['old_category_name'] = $catName;
        redirectAdmin('error', 'Gagal menambahkan kategori.', 'admin_categories.php');
    }

    case 'delete_category': {
        $catId = (int) ($_POST['category_id'] ?? 0);
        if ($catId <= 0) {
            redirectAdmin('error', 'ID kategori tidak valid.', 'admin_categories.php');
        }

        $detachStmt = mysqli_prepare($conn, 'UPDATE product SET category_id = NULL WHERE category_id = ?');
        mysqli_stmt_bind_param($detachStmt, 'i', $catId);
        mysqli_stmt_execute($detachStmt);
        mysqli_stmt_close($detachStmt);

        $stmt = mysqli_prepare($conn, 'DELETE FROM categories WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $catId);
        $deleted = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($deleted) {
            redirectAdmin('success', 'Kategori berhasil dihapus.', 'admin_categories.php');
        }

        redirectAdmin('error', 'Gagal menghapus kategori.', 'admin_categories.php');
    }

    case 'toggle_user_role': {
        $targetUserId = (int) ($_POST['user_id'] ?? 0);
        $newRole = $_POST['new_role'] ?? '';

        if ($targetUserId <= 0 || !in_array($newRole, ['admin', 'customer'], true)) {
            redirectAdmin('error', 'Permintaan perubahan role tidak valid.', 'admin_users.php');
        }

        if ($targetUserId === $currentAdminId) {
            redirectAdmin('error', 'Anda tidak dapat mengubah role akun Anda sendiri saat sedang login.', 'admin_users.php');
        }

        $stmt = mysqli_prepare($conn, 'UPDATE users SET role = ? WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'si', $newRole, $targetUserId);
        $updated = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($updated) {
            redirectAdmin('success', 'Role pengguna berhasil diubah menjadi ' . ucfirst($newRole) . '.', 'admin_users.php');
        }

        redirectAdmin('error', 'Gagal mengubah role pengguna.', 'admin_users.php');
    }

    case 'create_kasir_order': {
        $customerType = $_POST['customer_type'] ?? 'walkin';
        $selectedUserId = null;
        $customerName = '';

        if ($customerType === 'registered') {
            $uid = (int) ($_POST['user_id'] ?? 0);
            if ($uid <= 0) {
                redirectAdmin('error', 'Silakan pilih akun customer terdaftar.', 'admin_orders.php');
            }
            $uStmt = mysqli_prepare($conn, 'SELECT id, name FROM users WHERE id = ? LIMIT 1');
            mysqli_stmt_bind_param($uStmt, 'i', $uid);
            mysqli_stmt_execute($uStmt);
            $uRow = mysqli_fetch_assoc(mysqli_stmt_get_result($uStmt));
            mysqli_stmt_close($uStmt);

            if (!$uRow) {
                redirectAdmin('error', 'Akun customer tidak ditemukan.', 'admin_orders.php');
            }
            $selectedUserId = (int) $uRow['id'];
            $customerName = $uRow['name'];
        } else {
            $customerName = trim($_POST['walkin_name'] ?? '');
            if ($customerName === '') {
                $customerName = 'Pelanggan Kasir';
            }
        }

        $paymentMethod = $_POST['payment_method'] ?? 'tunai';
        if (!in_array($paymentMethod, ['tunai', 'qris', 'transfer'], true)) {
            redirectAdmin('error', 'Metode pembayaran kasir tidak valid.', 'admin_orders.php');
        }

        $initialStatus = $_POST['initial_status'] ?? 'completed';
        if (!in_array($initialStatus, ['completed', 'paid', 'pending_payment'], true)) {
            $initialStatus = 'completed';
        }

        $customerNote = trim($_POST['customer_note'] ?? '');
        $customerNote = ($customerNote !== '') ? $customerNote : null;

        $productIds = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        $requestedItems = [];

        if (is_array($productIds) && is_array($quantities)) {
            foreach ($productIds as $idx => $pid) {
                $requestedItems[] = [
                    'product_id' => (int) $pid,
                    'quantity'   => (int) ($quantities[$idx] ?? 0),
                ];
            }
        }

        $isPaidOrDone = in_array($initialStatus, ['paid', 'completed'], true);

        $result = createOrderWithItems($conn, [
            'user_id'        => $selectedUserId,
            'customer_name'  => $customerName,
            'order_source'   => 'kasir',
            'payment_method' => $paymentMethod,
            'payment_proof'  => null,
            'customer_note'  => $customerNote,
            'status'         => $initialStatus,
            'created_by'     => $currentAdminId,
            'verified_by'    => $isPaidOrDone ? $currentAdminId : null,
            'verified_at'    => $isPaidOrDone ? date('Y-m-d H:i:s') : null,
        ], $requestedItems);

        if (isset($result['error'])) {
            redirectAdmin('error', $result['error'], 'admin_orders.php');
        }

        redirectAdmin('success', 'Transaksi kasir ' . $result['order_code'] . ' (' . $customerName . ') berhasil dicatat.', 'admin_orders.php');
    }

    case 'update_order_status': {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $newStatus = $_POST['new_status'] ?? '';
        $allowed = ['paid', 'completed', 'rejected', 'cancelled'];

        if ($orderId <= 0 || !in_array($newStatus, $allowed, true)) {
            redirectAdmin('error', 'Permintaan perubahan status transaksi tidak valid.', 'admin_orders.php');
        }

        $checkStmt = mysqli_prepare($conn, 'SELECT id, order_code, verified_by FROM orders WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($checkStmt, 'i', $orderId);
        mysqli_stmt_execute($checkStmt);
        $order = mysqli_fetch_assoc(mysqli_stmt_get_result($checkStmt));
        mysqli_stmt_close($checkStmt);

        if (!$order) {
            redirectAdmin('error', 'Transaksi tidak ditemukan.', 'admin_orders.php');
        }

        if ($newStatus === 'paid' || ($newStatus === 'completed' && empty($order['verified_by']))) {
            $stmt = mysqli_prepare($conn, 'UPDATE orders SET status = ?, verified_by = ?, verified_at = NOW() WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'sii', $newStatus, $currentAdminId, $orderId);
        } else {
            $stmt = mysqli_prepare($conn, 'UPDATE orders SET status = ? WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'si', $newStatus, $orderId);
        }

        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($ok) {
            $meta = getOrderStatusMeta($newStatus);
            redirectAdmin('success', 'Status transaksi ' . $order['order_code'] . ' diperbarui menjadi "' . $meta['label'] . '".', 'admin_orders.php');
        }

        redirectAdmin('error', 'Gagal memperbarui status transaksi.', 'admin_orders.php');
    }

    default:
        redirectAdmin('error', 'Aksi tidak dikenali.');
}
