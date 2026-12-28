<?php

/**
 * Returns display label and CSS badge class for an order status.
 */
function getOrderStatusMeta(string $status): array
{
    $map = [
        'pending_payment'      => ['label' => 'Belum Bayar', 'badgeClass' => 'badge-warning'],
        'waiting_verification' => ['label' => 'Menunggu Verifikasi', 'badgeClass' => 'badge-info'],
        'paid'                 => ['label' => 'Lunas (Diproses)', 'badgeClass' => 'badge-green'],
        'completed'            => ['label' => 'Selesai', 'badgeClass' => 'badge-dark'],
        'rejected'             => ['label' => 'Bukti Ditolak', 'badgeClass' => 'badge-danger'],
        'cancelled'            => ['label' => 'Dibatalkan', 'badgeClass' => 'badge-danger'],
    ];

    return $map[$status] ?? ['label' => ucfirst($status), 'badgeClass' => 'badge-brown'];
}

/**
 * Returns human-readable label for payment method.
 */
function getPaymentMethodLabel(string $method): string
{
    $map = [
        'transfer' => 'Transfer Bank',
        'qris'     => 'QRIS',
        'tunai'    => 'Tunai (Kasir)',
        'cod'      => 'COD / Bayar di Tempat',
    ];

    return $map[$method] ?? ucfirst($method);
}

/**
 * Validates and saves an uploaded image inside uploads/<subDir>/.
 */
function handleImageUpload(array $file, string $subDir): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['error' => 'Gambar gagal diunggah.'];
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return ['error' => 'Ukuran gambar maksimal 2 MB.'];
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
        return ['error' => 'Format gambar tidak didukung (gunakan JPG, PNG, WEBP, atau AVIF).'];
    }

    $extension = $allowedTypes[$mime];
    $imageName = bin2hex(random_bytes(16)) . '.' . $extension;
    $cleanSubDir = trim($subDir, '/\\');
    $uploadDir = __DIR__ . '/../uploads/' . $cleanSubDir . '/';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $imageName)) {
        return ['error' => 'Gagal menyimpan file gambar.'];
    }

    return ['path' => 'uploads/' . $cleanSubDir . '/' . $imageName];
}

/**
 * Safely deletes a local uploaded file under uploads/<subDir>/.
 */
function deleteLocalUploadedFile(?string $relativePath, string $subDir): void
{
    if (!$relativePath) {
        return;
    }

    $cleanPath = ltrim($relativePath, '/');
    $expectedPrefix = 'uploads/' . trim($subDir, '/\\') . '/';
    if (strpos($cleanPath, $expectedPrefix) !== 0) {
        return;
    }

    $fullPath = __DIR__ . '/../' . $cleanPath;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

/**
 * Creates an order and its line items atomically using authoritative DB product prices.
 */
function createOrderWithItems(mysqli $conn, array $orderData, array $requestedItems): array
{
    // Merge duplicate product IDs and validate quantities
    $qtyByProductId = [];
    foreach ($requestedItems as $item) {
        $pid = (int) ($item['product_id'] ?? $item['id'] ?? 0);
        $qty = (int) ($item['quantity'] ?? $item['qty'] ?? 0);
        if ($pid <= 0 || $qty <= 0) {
            continue;
        }
        $qtyByProductId[$pid] = ($qtyByProductId[$pid] ?? 0) + $qty;
    }

    if (empty($qtyByProductId)) {
        return ['error' => 'Pilih minimal satu produk dengan jumlah valid.'];
    }

    $productIds = array_keys($qtyByProductId);
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $types = str_repeat('i', count($productIds));

    $prodStmt = mysqli_prepare($conn, "SELECT id, name, price FROM product WHERE id IN ($placeholders)");
    if (!$prodStmt) {
        return ['error' => 'Gagal memvalidasi data produk.'];
    }

    mysqli_stmt_bind_param($prodStmt, $types, ...$productIds);
    mysqli_stmt_execute($prodStmt);
    $prodRes = mysqli_stmt_get_result($prodStmt);

    $dbProducts = [];
    while ($row = mysqli_fetch_assoc($prodRes)) {
        $dbProducts[(int) $row['id']] = $row;
    }
    mysqli_stmt_close($prodStmt);

    if (count($dbProducts) !== count($productIds)) {
        return ['error' => 'Sebagian produk tidak ditemukan atau sudah dihapus.'];
    }

    $lineItems = [];
    $totalAmount = 0;
    foreach ($qtyByProductId as $pid => $qty) {
        $prod = $dbProducts[$pid];
        $unitPrice = (int) $prod['price'];
        $subtotal = $unitPrice * $qty;
        $totalAmount += $subtotal;
        $lineItems[] = [
            'product_id'    => $pid,
            'product_name'  => $prod['name'],
            'product_price' => $unitPrice,
            'quantity'      => $qty,
            'subtotal'      => $subtotal,
        ];
    }

    $orderCode = 'BB-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $userId = $orderData['user_id'] ?? null;
    $customerName = $orderData['customer_name'] ?? 'Pelanggan';
    $orderSource = $orderData['order_source'] ?? 'online';
    $paymentMethod = $orderData['payment_method'] ?? 'transfer';
    $paymentProof = $orderData['payment_proof'] ?? null;
    $customerNote = $orderData['customer_note'] ?? null;
    $status = $orderData['status'] ?? 'pending_payment';
    $createdBy = $orderData['created_by'] ?? null;
    $verifiedBy = $orderData['verified_by'] ?? null;
    $verifiedAt = $orderData['verified_at'] ?? null;

    mysqli_begin_transaction($conn);

    try {
        $orderSql = 'INSERT INTO orders
            (order_code, user_id, customer_name, order_source, total_amount, payment_method, payment_proof, customer_note, status, created_by, verified_by, verified_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        $orderStmt = mysqli_prepare($conn, $orderSql);
        if (!$orderStmt) {
            throw new RuntimeException('Gagal menyiapkan query pesanan.');
        }

        mysqli_stmt_bind_param(
            $orderStmt,
            'sississssiis',
            $orderCode,
            $userId,
            $customerName,
            $orderSource,
            $totalAmount,
            $paymentMethod,
            $paymentProof,
            $customerNote,
            $status,
            $createdBy,
            $verifiedBy,
            $verifiedAt
        );

        if (!mysqli_stmt_execute($orderStmt)) {
            mysqli_stmt_close($orderStmt);
            throw new RuntimeException('Gagal menyimpan pesanan.');
        }

        $orderId = (int) mysqli_insert_id($conn);
        mysqli_stmt_close($orderStmt);

        $itemSql = 'INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, subtotal)
                    VALUES (?, ?, ?, ?, ?, ?)';
        $itemStmt = mysqli_prepare($conn, $itemSql);
        if (!$itemStmt) {
            throw new RuntimeException('Gagal menyiapkan query item pesanan.');
        }

        foreach ($lineItems as $line) {
            mysqli_stmt_bind_param(
                $itemStmt,
                'iisiii',
                $orderId,
                $line['product_id'],
                $line['product_name'],
                $line['product_price'],
                $line['quantity'],
                $line['subtotal']
            );
            if (!mysqli_stmt_execute($itemStmt)) {
                mysqli_stmt_close($itemStmt);
                throw new RuntimeException('Gagal menyimpan item pesanan.');
            }
        }
        mysqli_stmt_close($itemStmt);

        mysqli_commit($conn);

        return [
            'order_id'     => $orderId,
            'order_code'   => $orderCode,
            'total_amount' => $totalAmount,
        ];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return ['error' => $e->getMessage()];
    }
}
