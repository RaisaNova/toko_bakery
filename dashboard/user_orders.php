<?php
require_once __DIR__ . '/../methods/customer_init.php';

$clearCartFlag = !empty($_SESSION['clear_cart_flag']);
unset($_SESSION['clear_cart_flag']);

$orders = getCustomerOrders($conn, $userId);

$pageTitle = 'Riwayat Transaksi';
$headingTitle = 'Riwayat Transaksi';
$headingSubtitle = 'Pantau seluruh riwayat pembelian Anda dan status verifikasi pembayaran.';
$activePage = 'orders';
$topbarRightHtml = '
    <a href="dashboard_user.php" class="btn btn-primary">
        <i class="fa-solid fa-plus"></i>
        <span>Pesan Menu Lagi</span>
    </a>
';

require __DIR__ . '/partials/layout_start.php';
?>

<section class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <h2>Daftar Transaksi Anda</h2>
            <p>Menampilkan pembelian online melalui website maupun pembelian langsung di kasir yang terhubung ke akun Anda.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode & Waktu</th>
                    <th>Sumber</th>
                    <th>Item Dibeli</th>
                    <th>Total</th>
                    <th>Metode</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 32px; color: var(--text-muted);">
                            Belum ada riwayat transaksi. Silakan pilih menu di halaman <a href="dashboard_user.php" style="color: var(--primary); font-weight: 700;">Menu Bakery</a>.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <?php
                        $statusMeta = getOrderStatusMeta($order['status']);
                        $methodLabel = getPaymentMethodLabel($order['payment_method']);
                        $itemCount = count($order['items']);
                        $firstItemName = $itemCount > 0 ? $order['items'][0]['product_name'] : '-';
                        $itemSummary = $firstItemName . ($itemCount > 1 ? ' +' . ($itemCount - 1) . ' lainnya' : '');
                        $orderPayload = [
                            'id'                 => (int) $order['id'],
                            'order_code'         => $order['order_code'],
                            'created_at'         => date('d M Y, H:i', strtotime($order['created_at'])),
                            'order_source'       => $order['order_source'],
                            'total_amount'       => (int) $order['total_amount'],
                            'payment_method'     => $methodLabel,
                            'payment_method_raw' => $order['payment_method'],
                            'payment_proof'      => $order['payment_proof'] ? '../' . ltrim($order['payment_proof'], '/') : '',
                            'customer_note'      => $order['customer_note'] ?: '-',
                            'status'             => $order['status'],
                            'status_label'       => $statusMeta['label'],
                            'status_class'       => $statusMeta['badgeClass'],
                            'items'              => $order['items'],
                        ];
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($order['order_code']) ?></strong>
                                <div style="font-size: 12px; color: var(--text);">
                                    <?= date('d M Y, H:i', strtotime($order['created_at'])) ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?= $order['order_source'] === 'kasir' ? 'badge-dark' : 'badge-brown' ?>">
                                    <?= $order['order_source'] === 'kasir' ? 'Kasir' : 'Website' ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($itemSummary) ?></td>
                            <td style="font-weight: 700; white-space: nowrap;">
                                Rp<?= number_format((float) $order['total_amount'], 0, ',', '.') ?>
                            </td>
                            <td><?= htmlspecialchars($methodLabel) ?></td>
                            <td>
                                <span class="badge <?= htmlspecialchars($statusMeta['badgeClass']) ?>">
                                    <?= htmlspecialchars($statusMeta['label']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-group">
                                    <button
                                        type="button"
                                        class="btn btn-outline btn-sm view-order-btn"
                                        data-order="<?= htmlspecialchars(json_encode($orderPayload), ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                        <i class="fa-regular fa-eye"></i>
                                        <span>Detail</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- ORDER DETAIL & PAYMENT UPLOAD MODAL -->
<div class="modal-backdrop" id="orderDetailModal">
    <div class="modal-card modal-wide">
        <div class="modal-header">
            <h3 id="modalOrderTitle">Detail Transaksi</h3>
            <button type="button" class="modal-close" onclick="closeModal('orderDetailModal')" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="form-grid">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                <div>
                    <div style="font-size: 12px; color: var(--text);">Waktu Pembelian</div>
                    <strong id="modalOrderDate">-</strong>
                </div>
                <span class="badge" id="modalOrderStatus">-</span>
            </div>

            <div class="order-items-box" id="modalOrderItems"></div>

            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 15px;">
                <span>Metode: <strong id="modalOrderMethod">-</strong></span>
                <span>Total: <strong id="modalOrderTotal">Rp0</strong></span>
            </div>

            <div class="payment-info-box">
                <strong>Catatan Pesanan:</strong> <span id="modalOrderNote">-</span>
            </div>

            <div id="modalProofPreviewWrap" style="display: none;">
                <label style="font-size: 12px; font-weight: 600; display: block; margin-bottom: 6px;">Bukti Pembayaran</label>
                <img id="modalProofImg" src="" alt="Bukti Pembayaran" class="proof-preview">
            </div>

            <div id="codInfoBox" class="payment-info-box" style="display: none;">
                <strong>Pembayaran COD / Bayar di Tempat:</strong> Pesanan ini tidak memerlukan unggahan bukti transfer. Pembayaran dilakukan langsung saat pesanan diambil atau diterima, lalu admin akan menandai pesanan sebagai lunas/selesai.
            </div>

            <form action="../methods/customer_actions.php" method="POST" enctype="multipart/form-data" id="uploadProofForm" class="form-grid" style="display: none; border-top: 1px solid var(--border); padding-top: 14px;">
                <input type="hidden" name="action" value="upload_payment_proof">
                <input type="hidden" name="order_id" id="uploadOrderId">

                <div class="payment-info-box">
                    <strong>Rekening Pembayaran:</strong> BCA <strong>1234-567-890</strong> a.n. <strong>Bake Borneo Bakery</strong> atau QRIS Bake Borneo.
                </div>

                <div class="form-field">
                    <label for="modalProofFile">Unggah Foto Bukti Pembayaran (JPG, PNG, WEBP maks 2MB)</label>
                    <input type="file" id="modalProofFile" name="payment_proof" accept="image/jpeg,image/png,image/webp,image/avif" required>
                </div>

                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-upload"></i>
                        <span>Kirim Bukti Pembayaran</span>
                    </button>
                    <a href="#" id="modalWaConfirmBtn" target="_blank" rel="noopener noreferrer" class="btn btn-outline">
                        <i class="fa-brands fa-whatsapp"></i>
                        <span>Konfirmasi ke WA Admin</span>
                    </a>
                </div>
            </form>

            <form action="../methods/customer_actions.php" method="POST" id="cancelOrderForm" style="display: none;" onsubmit="return confirm('Batalkan pesanan ini?');">
                <input type="hidden" name="action" value="cancel_order">
                <input type="hidden" name="order_id" id="cancelOrderId">
                <button type="submit" class="btn btn-danger btn-sm">
                    <i class="fa-solid fa-ban"></i>
                    <span>Batalkan Pesanan</span>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    <?php if ($clearCartFlag): ?>
    localStorage.removeItem('bake_borneo_cart_<?= $userId ?>');
    <?php endif; ?>

    function openModal(id) {
        document.getElementById(id).classList.add('open');
    }

    function closeModal(id) {
        document.getElementById(id).classList.remove('open');
    }

    document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) {
                backdrop.classList.remove('open');
            }
        });
    });

    function formatRupiah(amount) {
        return 'Rp' + Number(amount).toLocaleString('id-ID');
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    document.querySelectorAll('.view-order-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const order = JSON.parse(btn.dataset.order);

            document.getElementById('modalOrderTitle').textContent = 'Transaksi ' + order.order_code;
            document.getElementById('modalOrderDate').textContent = order.created_at;
            document.getElementById('modalOrderMethod').textContent = order.payment_method;
            document.getElementById('modalOrderTotal').textContent = formatRupiah(order.total_amount);
            document.getElementById('modalOrderNote').textContent = order.customer_note;

            const statusBadge = document.getElementById('modalOrderStatus');
            statusBadge.textContent = order.status_label;
            statusBadge.className = 'badge ' + order.status_class;

            const itemsContainer = document.getElementById('modalOrderItems');
            itemsContainer.innerHTML = order.items.map((item) => `
                <div class="order-item-row">
                    <span><strong>${escapeHtml(item.product_name)}</strong> (${item.quantity}x @ ${formatRupiah(item.product_price)})</span>
                    <strong>${formatRupiah(item.subtotal)}</strong>
                </div>
            `).join('');

            const proofWrap = document.getElementById('modalProofPreviewWrap');
            const proofImg = document.getElementById('modalProofImg');
            if (order.payment_proof) {
                proofImg.src = order.payment_proof;
                proofWrap.style.display = 'block';
            } else {
                proofWrap.style.display = 'none';
            }

            const uploadForm = document.getElementById('uploadProofForm');
            const codInfoBox = document.getElementById('codInfoBox');
            const cancelForm = document.getElementById('cancelOrderForm');
            const needsTransferProof = ['transfer', 'qris'].includes(order.payment_method_raw);

            if (needsTransferProof && (order.status === 'pending_payment' || order.status === 'rejected')) {
                document.getElementById('uploadOrderId').value = order.id;
                const waText = `Halo Admin Bake Borneo, saya <?= addslashes($userName) ?> ingin mengonfirmasi pembayaran untuk pesanan ${order.order_code} sebesar ${formatRupiah(order.total_amount)}.`;
                document.getElementById('modalWaConfirmBtn').href = 'https://wa.me/6281234567890?text=' + encodeURIComponent(waText);
                uploadForm.style.display = 'flex';
                codInfoBox.style.display = 'none';
            } else if (order.payment_method_raw === 'cod' && order.status === 'pending_payment') {
                uploadForm.style.display = 'none';
                codInfoBox.style.display = 'block';
            } else {
                uploadForm.style.display = 'none';
                codInfoBox.style.display = 'none';
            }

            if (order.status === 'pending_payment') {
                document.getElementById('cancelOrderId').value = order.id;
                cancelForm.style.display = 'block';
            } else {
                cancelForm.style.display = 'none';
            }

            openModal('orderDetailModal');
        });
    });
</script>

<?php require __DIR__ . '/partials/layout_end.php'; ?>
