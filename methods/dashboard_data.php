<?php

/**
 * Fetches all bakery categories sorted by name.
 */
function getAllCategories(mysqli $conn): array
{
    $categories = [];
    $result = mysqli_query($conn, 'SELECT id, name FROM categories ORDER BY name ASC');
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $categories[] = $row;
        }
    }
    return $categories;
}

/**
 * Fetches all categories along with the number of products in each category.
 */
function getCategoriesWithCount(mysqli $conn): array
{
    $categories = [];
    $query = 'SELECT c.id, c.name, COUNT(p.id) AS product_count
              FROM categories c
              LEFT JOIN product p ON p.category_id = c.id
              GROUP BY c.id, c.name
              ORDER BY c.name ASC';
    $result = mysqli_query($conn, $query);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $categories[] = $row;
        }
    }
    return $categories;
}

/**
 * Fetches all products joined with their category name.
 */
function getAllProducts(mysqli $conn): array
{
    $products = [];
    $query = 'SELECT p.id, p.name, p.price, p.image, p.description, p.category_id, p.created_at, c.name AS category_name
              FROM product p
              LEFT JOIN categories c ON p.category_id = c.id
              ORDER BY p.created_at DESC, p.id DESC';
    $result = mysqli_query($conn, $query);
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $products[] = $row;
        }
    }
    return $products;
}

/**
 * Fetches all registered users along with customer and admin counts.
 */
function getUsersSummary(mysqli $conn): array
{
    $users = [];
    $customerCount = 0;
    $adminCount = 0;

    $result = mysqli_query($conn, 'SELECT id, name, email, role FROM users ORDER BY id DESC');
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $users[] = $row;
            if ($row['role'] === 'admin') {
                $adminCount++;
            } else {
                $customerCount++;
            }
        }
    }

    return [
        'users' => $users,
        'customerCount' => $customerCount,
        'adminCount' => $adminCount,
    ];
}

/**
 * Fetches order_items grouped by order_id for a given list of order IDs.
 */
function getOrderItemsGrouped(mysqli $conn, array $orderIds): array
{
    if (empty($orderIds)) {
        return [];
    }

    $orderIds = array_values(array_unique(array_map('intval', $orderIds)));
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $types = str_repeat('i', count($orderIds));

    $stmt = mysqli_prepare($conn, "SELECT id, order_id, product_id, product_name, product_price, quantity, subtotal FROM order_items WHERE order_id IN ($placeholders) ORDER BY id ASC");
    if (!$stmt) {
        return [];
    }

    mysqli_stmt_bind_param($stmt, $types, ...$orderIds);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $grouped = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $grouped[(int) $row['order_id']][] = $row;
    }
    mysqli_stmt_close($stmt);

    return $grouped;
}

/**
 * Fetches transaction history for a specific customer (both online & cashier-assigned).
 */
function getCustomerOrders(mysqli $conn, int $userId): array
{
    $orders = [];
    $sql = 'SELECT o.*, v.name AS verifier_name
            FROM orders o
            LEFT JOIN users v ON o.verified_by = v.id
            WHERE o.user_id = ?
            ORDER BY o.created_at DESC, o.id DESC';
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return [];
    }

    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $orderIds = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $row['items'] = [];
        $orders[(int) $row['id']] = $row;
        $orderIds[] = (int) $row['id'];
    }
    mysqli_stmt_close($stmt);

    $groupedItems = getOrderItemsGrouped($conn, $orderIds);
    foreach ($groupedItems as $oid => $items) {
        if (isset($orders[$oid])) {
            $orders[$oid]['items'] = $items;
        }
    }

    return array_values($orders);
}

/**
 * Fetches all orders for admin management, optionally filtered by status.
 */
function getAllOrders(mysqli $conn, ?string $statusFilter = null): array
{
    $orders = [];
    $allowedStatuses = ['pending_payment', 'waiting_verification', 'paid', 'completed', 'rejected', 'cancelled'];
    $hasFilter = ($statusFilter !== null && in_array($statusFilter, $allowedStatuses, true));

    $sql = 'SELECT o.*, u.email AS customer_email, v.name AS verifier_name
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            LEFT JOIN users v ON o.verified_by = v.id';

    if ($hasFilter) {
        $sql .= ' WHERE o.status = ?';
    }
    $sql .= ' ORDER BY o.created_at DESC, o.id DESC';

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return [];
    }

    if ($hasFilter) {
        mysqli_stmt_bind_param($stmt, 's', $statusFilter);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $orderIds = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $row['items'] = [];
        $orders[(int) $row['id']] = $row;
        $orderIds[] = (int) $row['id'];
    }
    mysqli_stmt_close($stmt);

    $groupedItems = getOrderItemsGrouped($conn, $orderIds);
    foreach ($groupedItems as $oid => $items) {
        if (isset($orders[$oid])) {
            $orders[$oid]['items'] = $items;
        }
    }

    return array_values($orders);
}

/**
 * Returns distinct years present in orders, always including the current year.
 */
function getFinancialReportYears(mysqli $conn): array
{
    $currentYear = (int) date('Y');
    $years = [$currentYear];

    $result = mysqli_query($conn, 'SELECT DISTINCT YEAR(created_at) AS yr FROM orders WHERE created_at IS NOT NULL ORDER BY yr DESC');
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $yr = (int) ($row['yr'] ?? 0);
            if ($yr >= 2000 && $yr <= 2100 && !in_array($yr, $years, true)) {
                $years[] = $yr;
            }
        }
    }

    rsort($years);
    return $years;
}

/**
 * Aggregates annual financial & buyer-channel (website online vs in-person kasir) report data.
 * Recognized revenue includes orders with status 'paid' or 'completed'.
 */
function getFinancialReportData(mysqli $conn, int $year): array
{
    $shortMonths = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $fullMonths = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    $monthly = [];
    for ($m = 1; $m <= 12; $m++) {
        $monthly[$m] = [
            'month'         => $m,
            'label'         => $shortMonths[$m],
            'fullLabel'     => $fullMonths[$m],
            'onlineRevenue' => 0,
            'onlineCount'   => 0,
            'kasirRevenue'  => 0,
            'kasirCount'    => 0,
            'totalRevenue'  => 0,
            'totalOrders'   => 0,
        ];
    }

    $summary = [
        'totalRevenue'   => 0,
        'totalOrders'    => 0,
        'onlineRevenue'  => 0,
        'onlineCount'    => 0,
        'kasirRevenue'   => 0,
        'kasirCount'     => 0,
        'avgOrderValue'  => 0,
        'pendingRevenue' => 0,
        'pendingCount'   => 0,
        'failedCount'    => 0,
        'bestMonthLabel' => '-',
        'bestMonthTotal' => 0,
    ];

    // 1. Monthly breakdown for recognized revenue (paid & completed) by order_source
    $monthlySql = "SELECT MONTH(created_at) AS month_num,
                          order_source,
                          COUNT(*) AS order_count,
                          COALESCE(SUM(total_amount), 0) AS revenue
                   FROM orders
                   WHERE YEAR(created_at) = ?
                     AND status IN ('paid', 'completed')
                   GROUP BY MONTH(created_at), order_source
                   ORDER BY month_num ASC";
    $stmt = mysqli_prepare($conn, $monthlySql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $year);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $m = (int) $row['month_num'];
            if (!isset($monthly[$m])) {
                continue;
            }
            $source = $row['order_source'];
            $count = (int) $row['order_count'];
            $revenue = (int) $row['revenue'];

            if ($source === 'kasir') {
                $monthly[$m]['kasirCount'] += $count;
                $monthly[$m]['kasirRevenue'] += $revenue;
                $summary['kasirCount'] += $count;
                $summary['kasirRevenue'] += $revenue;
            } else {
                $monthly[$m]['onlineCount'] += $count;
                $monthly[$m]['onlineRevenue'] += $revenue;
                $summary['onlineCount'] += $count;
                $summary['onlineRevenue'] += $revenue;
            }

            $monthly[$m]['totalOrders'] += $count;
            $monthly[$m]['totalRevenue'] += $revenue;
            $summary['totalOrders'] += $count;
            $summary['totalRevenue'] += $revenue;
        }
        mysqli_stmt_close($stmt);
    }

    if ($summary['totalOrders'] > 0) {
        $summary['avgOrderValue'] = (int) round($summary['totalRevenue'] / $summary['totalOrders']);
    }

    foreach ($monthly as $entry) {
        if ($entry['totalRevenue'] > $summary['bestMonthTotal']) {
            $summary['bestMonthTotal'] = $entry['totalRevenue'];
            $summary['bestMonthLabel'] = $entry['fullLabel'];
        }
    }

    // 2. Status breakdown across all orders in the selected year
    $statusCounts = [
        'pending_payment'      => 0,
        'waiting_verification' => 0,
        'paid'                 => 0,
        'completed'            => 0,
        'rejected'             => 0,
        'cancelled'            => 0,
    ];
    $statusSql = 'SELECT status, COUNT(*) AS order_count, COALESCE(SUM(total_amount), 0) AS total_amount
                  FROM orders
                  WHERE YEAR(created_at) = ?
                  GROUP BY status';
    $stmt = mysqli_prepare($conn, $statusSql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $year);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $st = $row['status'];
            $cnt = (int) $row['order_count'];
            $amt = (int) $row['total_amount'];
            if (array_key_exists($st, $statusCounts)) {
                $statusCounts[$st] = $cnt;
            }
            if (in_array($st, ['pending_payment', 'waiting_verification'], true)) {
                $summary['pendingCount'] += $cnt;
                $summary['pendingRevenue'] += $amt;
            } elseif (in_array($st, ['rejected', 'cancelled'], true)) {
                $summary['failedCount'] += $cnt;
            }
        }
        mysqli_stmt_close($stmt);
    }

    // 3. Payment method breakdown for recognized revenue
    $paymentMethods = [];
    $pmSql = "SELECT payment_method,
                     COUNT(*) AS order_count,
                     COALESCE(SUM(total_amount), 0) AS revenue
              FROM orders
              WHERE YEAR(created_at) = ?
                AND status IN ('paid', 'completed')
              GROUP BY payment_method
              ORDER BY revenue DESC";
    $stmt = mysqli_prepare($conn, $pmSql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $year);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $paymentMethods[] = [
                'method'  => $row['payment_method'],
                'count'   => (int) $row['order_count'],
                'revenue' => (int) $row['revenue'],
            ];
        }
        mysqli_stmt_close($stmt);
    }

    // 4. Top 5 best-selling products for recognized revenue
    $topProducts = [];
    $topSql = "SELECT oi.product_name,
                      SUM(oi.quantity) AS total_qty,
                      COALESCE(SUM(oi.subtotal), 0) AS total_revenue
               FROM order_items oi
               INNER JOIN orders o ON o.id = oi.order_id
               WHERE YEAR(o.created_at) = ?
                 AND o.status IN ('paid', 'completed')
               GROUP BY oi.product_name
               ORDER BY total_qty DESC, total_revenue DESC
               LIMIT 5";
    $stmt = mysqli_prepare($conn, $topSql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $year);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $topProducts[] = [
                'product_name'  => $row['product_name'],
                'total_qty'     => (int) $row['total_qty'],
                'total_revenue' => (int) $row['total_revenue'],
            ];
        }
        mysqli_stmt_close($stmt);
    }

    return [
        'year'           => $year,
        'summary'        => $summary,
        'monthly'        => array_values($monthly),
        'statusCounts'   => $statusCounts,
        'paymentMethods' => $paymentMethods,
        'topProducts'    => $topProducts,
    ];
}
