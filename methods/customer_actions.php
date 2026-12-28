<?php
require_once __DIR__ . '/../auth/auth_helper.php';
requireRole('customer', '../');
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/order_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../dashboard/user_orders.php');
    exit;
}

$action = $_POST['action'] ?? '';
$userId = (int) ($_SESSION['user_id'] ?? 0);
$userName = $_SESSION['user_name'] ?? 'Customer';

function redirectCustomer(string $type, string $message, string $page = 'user_orders.php'): void
{
    $_SESSION['flash_' . $type] = $message;
    header('Location: ../dashboard/' . $page);
    exit;
}

switch ($action) {
    case 'create_order': {
        $itemsJson = $_POST['items_json'] ?? '[]';
        $decodedItems = json_decode($itemsJson, true);
        if (!is_array($decodedItems) || empty($decodedItems)) {
            redirectCustomer('error', 'Keranjang kosong atau format pesanan tidak valid.', 'user_cart.php');
        }

        $paymentMethod = $_POST['payment_method'] ?? 'transfer';
        if (!in_array($paymentMethod, ['transfer', 'qris', 'cod'], true)) {
            redirectCustomer('error', 'Metode pembayaran tidak valid.', 'user_cart.php');
        }

        $customerNote = trim($_POST['customer_note'] ?? '');
        $customerNote = ($customerNote !== '') ? $customerNote : null;

        $paymentProofPath = null;
        $initialStatus = 'pending_payment';

        if (in_array($paymentMethod, ['transfer', 'qris'], true)) {
            if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] === UPLOAD_ERR_NO_FILE) {
                redirectCustomer('error', 'Untuk metode Transfer Bank atau QRIS, bukti pembayaran wajib diunggah.', 'user_cart.php');
            }

            $upload = handleImageUpload($_FILES['payment_proof'], 'payments');
            if (isset($upload['error'])) {
                redirectCustomer('error', $upload['error'], 'user_cart.php');
            }
            $paymentProofPath = $upload['path'];
            $initialStatus = 'waiting_verification';
        }

        $result = createOrderWithItems($conn, [
            'user_id'        => $userId,
            'customer_name'  => $userName,
            'order_source'   => 'online',
            'payment_method' => $paymentMethod,
            'payment_proof'  => $paymentProofPath,
            'customer_note'  => $customerNote,
            'status'         => $initialStatus,
            'created_by'     => $userId,
        ], $decodedItems);

        if (isset($result['error'])) {
            deleteLocalUploadedFile($paymentProofPath, 'payments');
            redirectCustomer('error', $result['error'], 'user_cart.php');
        }

        $_SESSION['clear_cart_flag'] = true;
        $msg = 'Pesanan ' . $result['order_code'] . ' berhasil dibuat! ';
        $msg .= ($initialStatus === 'waiting_verification')
            ? 'Bukti pembayaran Anda sedang menunggu verifikasi admin.'
            : 'Silakan lakukan pembayaran dan unggah bukti transfer di bawah.';
        redirectCustomer('success', $msg, 'user_orders.php');
    }

    case 'upload_payment_proof': {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        if ($orderId <= 0) {
            redirectCustomer('error', 'ID pesanan tidak valid.', 'user_orders.php');
        }

        $stmt = mysqli_prepare($conn, 'SELECT id, order_code, payment_method, status, payment_proof FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 'ii', $orderId, $userId);
        mysqli_stmt_execute($stmt);
        $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$order) {
            redirectCustomer('error', 'Transaksi tidak ditemukan.', 'user_orders.php');
        }

        if (!in_array($order['payment_method'], ['transfer', 'qris'], true)) {
            redirectCustomer('error', 'Metode pembayaran COD / Tunai tidak memerlukan unggahan bukti transfer.', 'user_orders.php');
        }

        if (!in_array($order['status'], ['pending_payment', 'rejected'], true)) {
            redirectCustomer('error', 'Status transaksi ini tidak memerlukan unggahan bukti pembayaran.', 'user_orders.php');
        }

        if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] === UPLOAD_ERR_NO_FILE) {
            redirectCustomer('error', 'Silakan pilih foto bukti pembayaran terlebih dahulu.', 'user_orders.php');
        }

        $upload = handleImageUpload($_FILES['payment_proof'], 'payments');
        if (isset($upload['error'])) {
            redirectCustomer('error', $upload['error'], 'user_orders.php');
        }

        $newProofPath = $upload['path'];
        $updStmt = mysqli_prepare($conn, "UPDATE orders SET payment_proof = ?, status = 'waiting_verification' WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($updStmt, 'sii', $newProofPath, $orderId, $userId);
        $ok = mysqli_stmt_execute($updStmt);
        mysqli_stmt_close($updStmt);

        if ($ok) {
            deleteLocalUploadedFile($order['payment_proof'], 'payments');
            redirectCustomer('success', 'Bukti pembayaran untuk ' . $order['order_code'] . ' berhasil diunggah. Menunggu pengecekan admin.', 'user_orders.php');
        }

        deleteLocalUploadedFile($newProofPath, 'payments');
        redirectCustomer('error', 'Gagal memperbarui bukti pembayaran.', 'user_orders.php');
    }

    case 'cancel_order': {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        if ($orderId <= 0) {
            redirectCustomer('error', 'ID pesanan tidak valid.', 'user_orders.php');
        }

        $stmt = mysqli_prepare($conn, "UPDATE orders SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'pending_payment'");
        mysqli_stmt_bind_param($stmt, 'ii', $orderId, $userId);
        mysqli_stmt_execute($stmt);
        $affected = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($affected > 0) {
            redirectCustomer('success', 'Pesanan berhasil dibatalkan.', 'user_orders.php');
        }

        redirectCustomer('error', 'Pesanan tidak dapat dibatalkan karena sudah diproses atau tidak ditemukan.', 'user_orders.php');
    }

    default:
        redirectCustomer('error', 'Aksi tidak dikenali.', 'user_orders.php');
}
