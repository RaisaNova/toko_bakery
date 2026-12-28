<?php
require_once __DIR__ . '/../methods/admin_init.php';

$orders = getAllOrders($conn);
$products = getAllProducts($conn);
$usersSummary = getUsersSummary($conn);
$allUsers = $usersSummary['users'];

$pageTitle = 'Kelola Transaksi';
$headingTitle = 'Kelola Transaksi & Kasir';
$headingSubtitle = 'Verifikasi pembayaran online dari customer serta input pembelian langsung di kasir.';
$activePage = 'orders';
$topbarRightHtml = '
    <div class="search-box">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="orderSearchInput" placeholder="Cari kode atau nama pembeli...">
    </div>
    <button type="button" class="btn btn-primary" onclick="openModal(\'kasirOrderModal\')">
        <i class="fa-solid fa-cash-register"></i>
        <span>Input Transaksi Kasir</span>
    </button>
';

require __DIR__ . '/partials/layout_start.php';
?>

<section class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <h2>Daftar Transaksi</h2>
            <p>Klik <strong>Cek &amp; Proses</strong> untuk memeriksa bukti pembayaran atau mengubah status pesanan.</p>
        </div>
        <div class="action-group">
            <select id="statusFilterSelect" class="filter-select" aria-label="Filter status transaksi">
                <option value="all">Semua Status</option>
                <option value="waiting_verification">Menunggu Verifikasi</option>
                <option value="pending_payment">Belum Bayar</option>
                <option value="paid">Lunas (Diproses)</option>
                <option value="completed">Selesai</option>
                <option value="rejected">Bukti Ditolak</option>
                <option value="cancelled">Dibatalkan</option>
            </select>
            <button type="button" class="btn btn-primary btn-sm" onclick="openModal('kasirOrderModal')">
                <i class="fa-solid fa-plus"></i>
                <span>Transaksi Kasir</span>
            </button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table" id="adminOrdersTable">
            <thead>
                <tr>
                    <th>Kode &amp; Tanggal</th>
                    <th>Pembeli</th>
                    <th>Sumber</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 32px; color: var(--text-muted);">
                            Belum ada transaksi tercatat.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <?php
                        $statusMeta = getOrderStatusMeta($order['status']);
                        $methodLabel = getPaymentMethodLabel($order['payment_method']);
                        $hasProof = !empty($order['payment_proof']);
                        $payload = [
                            'id'             => (int) $order['id'],
                            'order_code'     => $order['order_code'],
                            'customer_name'  => $order['customer_name'],
                            'customer_email' => $order['customer_email'] ?: 'Walk-in / Tanpa akun',
                            'order_source'   => $order['order_source'] === 'kasir' ? 'Kasir' : 'Website Online',
                            'created_at'     => date('d M Y, H:i', strtotime($order['created_at'])),
                            'total_amount'       => (int) $order['total_amount'],
                            'payment_method'     => $methodLabel,
                            'payment_method_raw' => $order['payment_method'],
                            'payment_proof'      => $hasProof ? '../' . ltrim($order['payment_proof'], '/') : '',
                            'customer_note'  => $order['customer_note'] ?: '-',
                            'status'         => $order['status'],
                            'status_label'   => $statusMeta['label'],
                            'status_class'   => $statusMeta['badgeClass'],
                            'verifier_name'  => $order['verifier_name'] ?: '',
                            'verified_at'    => $order['verified_at'] ? date('d M Y, H:i', strtotime($order['verified_at'])) : '',
                            'items'          => $order['items'],
                        ];
                        ?>
                        <tr
                            data-status="<?= htmlspecialchars($order['status']) ?>"
                            data-search="<?= htmlspecialchars(strtolower($order['order_code'] . ' ' . $order['customer_name'])) ?>"
                        >
                            <td>
                                <strong><?= htmlspecialchars($order['order_code']) ?></strong>
                                <div style="font-size: 12px; color: var(--text);">
                                    <?= date('d M Y, H:i', strtotime($order['created_at'])) ?>
                                </div>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($order['customer_name']) ?></strong>
                                <div style="font-size: 12px; color: var(--text);">
                                    <?= htmlspecialchars($order['customer_email'] ?: 'Pelanggan Kasir') ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?= $order['order_source'] === 'kasir' ? 'badge-dark' : 'badge-brown' ?>">
                                    <?= $order['order_source'] === 'kasir' ? 'Kasir' : 'Online' ?>
                                </span>
                            </td>
                            <td style="font-weight: 700; white-space: nowrap;">
                                Rp<?= number_format((float) $order['total_amount'], 0, ',', '.') ?>
                            </td>
                            <td>
                                <div><?= htmlspecialchars($methodLabel) ?></div>
                                <?php if ($hasProof): ?>
                                    <span style="font-size: 11px; color: var(--success-text); font-weight: 600;">
                                        <i class="fa-solid fa-image"></i> Ada Bukti
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= htmlspecialchars($statusMeta['badgeClass']) ?>">
                                    <?= htmlspecialchars($statusMeta['label']) ?>
                                </span>
                            </td>
                            <td>
                                <button
                                    type="button"
                                    class="btn btn-outline btn-sm manage-order-btn"
                                    data-order="<?= htmlspecialchars(json_encode($payload), ENT_QUOTES, 'UTF-8') ?>"
                                >
                                    <i class="fa-solid fa-clipboard-check"></i>
                                    <span>Cek &amp; Proses</span>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- ADMIN VERIFY & DETAIL ORDER MODAL -->
<div class="modal-backdrop" id="adminOrderModal">
    <div class="modal-card modal-wide">
        <div class="modal-header">
            <h3 id="admOrderTitle">Detail Transaksi</h3>
            <button type="button" class="modal-close" onclick="closeModal('adminOrderModal')" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="form-grid">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap;">
                <div>
                    <strong id="admCustomerName">-</strong>
                    <div style="font-size: 12px; color: var(--text);" id="admCustomerMeta">-</div>
                </div>
                <span class="badge" id="admOrderStatus">-</span>
            </div>

            <div class="order-items-box" id="admOrderItems"></div>

            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 15px;">
                <span>Metode: <strong id="admOrderMethod">-</strong> (<span id="admOrderSource">-</span>)</span>
                <span>Total: <strong id="admOrderTotal">Rp0</strong></span>
            </div>

            <div class="payment-info-box">
                <strong>Catatan:</strong> <span id="admOrderNote">-</span>
                <div id="admVerifierInfo" style="margin-top: 6px; font-size: 12px; color: var(--text); display: none;"></div>
            </div>

            <div id="admProofWrap" style="display: none;">
                <label style="font-size: 12px; font-weight: 600; display: block; margin-bottom: 6px;">Bukti Pembayaran Customer</label>
                <img id="admProofImg" src="" alt="Bukti Pembayaran" class="proof-preview">
            </div>
            <div id="admNoProofMsg" style="font-size: 12px; color: var(--text-muted); display: none;">
                Belum ada foto bukti pembayaran yang diunggah untuk transaksi ini.
            </div>

            <form action="../methods/admin_actions.php" method="POST" id="admStatusForm" style="display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; border-top: 1px solid var(--border); padding-top: 14px;">
                <input type="hidden" name="action" value="update_order_status">
                <input type="hidden" name="order_id" id="admOrderId">

                <div class="form-field" style="flex: 1; min-width: 210px;">
                    <label for="admStatusSelect">Ubah Status Pembayaran / Pesanan</label>
                    <select name="new_status" id="admStatusSelect" required>
                        <option value="paid">Lunas (Diproses)</option>
                        <option value="completed">Selesai</option>
                        <option value="rejected">Tolak Bukti Pembayaran</option>
                        <option value="cancelled">Batalkan Pesanan</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Status</span>
                </button>
            </form>
        </div>
    </div>
</div>

<!-- KASIR INPUT TRANSACTION MODAL -->
<div class="modal-backdrop" id="kasirOrderModal">
    <div class="modal-card modal-wide">
        <div class="modal-header">
            <h3>Input Transaksi Kasir</h3>
            <button type="button" class="modal-close" onclick="closeModal('kasirOrderModal')" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="../methods/admin_actions.php" method="POST" class="form-grid" id="kasirForm">
            <input type="hidden" name="action" value="create_kasir_order">

            <div class="form-field">
                <label for="customerTypeSelect">Tipe Pembeli</label>
                <select name="customer_type" id="customerTypeSelect">
                    <option value="walkin">Pelanggan Langsung (Walk-in / Tanpa Akun)</option>
                    <option value="registered">Customer Terdaftar (Tercatat di Riwayat User)</option>
                </select>
            </div>

            <div class="form-field" id="walkinNameGroup">
                <label for="walkin_name">Nama Pembeli</label>
                <input type="text" id="walkin_name" name="walkin_name" placeholder="Contoh: Budi (atau kosongkan untuk 'Pelanggan Kasir')">
            </div>

            <div class="form-field" id="registeredUserGroup" style="display: none;">
                <label for="registered_user_id">Pilih Akun Pengguna</label>
                <select name="user_id" id="registered_user_id">
                    <option value="">-- Pilih Pengguna --</option>
                    <?php foreach ($allUsers as $u): ?>
                        <option value="<?= (int) $u['id'] ?>">
                            <?= htmlspecialchars($u['name']) ?> (<?= htmlspecialchars($u['email']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-field">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <label>Produk yang Dibeli</label>
                    <button type="button" class="btn btn-outline btn-sm" onclick="addKasirItemRow()">
                        <i class="fa-solid fa-plus"></i>
                        <span>Tambah Produk</span>
                    </button>
                </div>

                <div id="kasirItemsContainer" style="display: flex; flex-direction: column; gap: 8px; margin-top: 6px;"></div>
            </div>

            <div class="cart-summary-row" style="margin-bottom: 0;">
                <span>Total Transaksi Kasir</span>
                <strong id="kasirTotalDisplay">Rp0</strong>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="form-field">
                    <label for="kasirPaymentMethod">Metode Pembayaran</label>
                    <select name="payment_method" id="kasirPaymentMethod" required>
                        <option value="tunai">Tunai (Kasir)</option>
                        <option value="qris">QRIS</option>
                        <option value="transfer">Transfer Bank</option>
                    </select>
                </div>

                <div class="form-field">
                    <label for="kasirInitialStatus">Status Transaksi</label>
                    <select name="initial_status" id="kasirInitialStatus" required>
                        <option value="completed">Selesai (Sudah Dibayar &amp; Diambil)</option>
                        <option value="paid">Lunas (Diproses)</option>
                        <option value="pending_payment">Belum Bayar</option>
                    </select>
                </div>
            </div>

            <div class="form-field">
                <label for="kasirNote">Catatan (Opsional)</label>
                <input type="text" id="kasirNote" name="customer_note" placeholder="Catatan tambahan transaksi...">
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('kasirOrderModal')">Batal</button>
                <button type="submit" class="btn btn-primary" <?= empty($products) ? 'disabled' : '' ?>>
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Transaksi</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const catalogProducts = <?= json_encode(array_map(function ($p) {
        return ['id' => (int) $p['id'], 'name' => $p['name'], 'price' => (int) $p['price']];
    }, $products)) ?>;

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

    // Filter & search
    const statusFilterSelect = document.getElementById('statusFilterSelect');
    const searchInput = document.getElementById('orderSearchInput');
    const orderRows = document.querySelectorAll('#adminOrdersTable tbody tr[data-status]');

    function filterOrders() {
        const selectedStatus = statusFilterSelect.value;
        const kw = searchInput.value.trim().toLowerCase();
        orderRows.forEach((row) => {
            const st = row.dataset.status || '';
            const txt = row.dataset.search || '';
            const matchSt = selectedStatus === 'all' || st === selectedStatus;
            const matchKw = txt.includes(kw);
            row.style.display = matchSt && matchKw ? '' : 'none';
        });
    }

    statusFilterSelect.addEventListener('change', filterOrders);
    searchInput.addEventListener('input', filterOrders);

    // Admin detail & verification modal
    document.querySelectorAll('.manage-order-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const order = JSON.parse(btn.dataset.order);
            document.getElementById('admOrderTitle').textContent = 'Transaksi ' + order.order_code;
            document.getElementById('admCustomerName').textContent = order.customer_name;
            document.getElementById('admCustomerMeta').textContent = order.customer_email + ' • ' + order.created_at;
            document.getElementById('admOrderMethod').textContent = order.payment_method;
            document.getElementById('admOrderSource').textContent = order.order_source;
            document.getElementById('admOrderTotal').textContent = formatRupiah(order.total_amount);
            document.getElementById('admOrderNote').textContent = order.customer_note;
            document.getElementById('admOrderId').value = order.id;

            const badge = document.getElementById('admOrderStatus');
            badge.textContent = order.status_label;
            badge.className = 'badge ' + order.status_class;

            const verifierInfo = document.getElementById('admVerifierInfo');
            if (order.verifier_name) {
                verifierInfo.textContent = 'Diverifikasi oleh ' + order.verifier_name + (order.verified_at ? ' pada ' + order.verified_at : '');
                verifierInfo.style.display = 'block';
            } else {
                verifierInfo.style.display = 'none';
            }

            document.getElementById('admOrderItems').innerHTML = order.items.map((item) => `
                <div class="order-item-row">
                    <span><strong>${escapeHtml(item.product_name)}</strong> (${item.quantity}x @ ${formatRupiah(item.product_price)})</span>
                    <strong>${formatRupiah(item.subtotal)}</strong>
                </div>
            `).join('');

            const proofWrap = document.getElementById('admProofWrap');
            const noProofMsg = document.getElementById('admNoProofMsg');
            if (order.payment_proof) {
                document.getElementById('admProofImg').src = order.payment_proof;
                proofWrap.style.display = 'block';
                noProofMsg.style.display = 'none';
            } else {
                proofWrap.style.display = 'none';
                noProofMsg.textContent = ['cod', 'tunai'].includes(order.payment_method_raw)
                    ? 'Metode COD / Tunai — pembayaran dilakukan langsung tanpa bukti transfer.'
                    : 'Belum ada foto bukti pembayaran yang diunggah untuk transaksi ini.';
                noProofMsg.style.display = 'block';
            }

            const statusSelect = document.getElementById('admStatusSelect');
            if (['paid', 'completed', 'rejected', 'cancelled'].includes(order.status)) {
                statusSelect.value = order.status;
            } else {
                statusSelect.value = 'paid';
            }

            openModal('adminOrderModal');
        });
    });

    // Kasir modal customer toggle & multi-item rows
    const customerTypeSelect = document.getElementById('customerTypeSelect');
    const walkinNameGroup = document.getElementById('walkinNameGroup');
    const registeredUserGroup = document.getElementById('registeredUserGroup');
    const registeredUserSelect = document.getElementById('registered_user_id');

    customerTypeSelect.addEventListener('change', () => {
        if (customerTypeSelect.value === 'registered') {
            walkinNameGroup.style.display = 'none';
            registeredUserGroup.style.display = 'flex';
            registeredUserSelect.required = true;
        } else {
            walkinNameGroup.style.display = 'flex';
            registeredUserGroup.style.display = 'none';
            registeredUserSelect.required = false;
        }
    });

    const kasirItemsContainer = document.getElementById('kasirItemsContainer');
    const kasirTotalDisplay = document.getElementById('kasirTotalDisplay');

    function recalculateKasirTotal() {
        let total = 0;
        kasirItemsContainer.querySelectorAll('.kasir-item-row').forEach((row) => {
            const sel = row.querySelector('select');
            const qtyInput = row.querySelector('input[type="number"]');
            const selectedOpt = sel.options[sel.selectedIndex];
            const price = Number(selectedOpt ? selectedOpt.dataset.price || 0 : 0);
            const qty = Math.max(0, Number(qtyInput.value || 0));
            total += price * qty;
        });
        kasirTotalDisplay.textContent = formatRupiah(total);
    }

    window.addKasirItemRow = function () {
        if (catalogProducts.length === 0) {
            kasirItemsContainer.innerHTML = '<div style="font-size: 13px; color: var(--danger-text);">Belum ada produk di database.</div>';
            return;
        }
        const row = document.createElement('div');
        row.className = 'kasir-item-row';

        const optionsHtml = catalogProducts.map((p) =>
            `<option value="${p.id}" data-price="${p.price}">${escapeHtml(p.name)} (${formatRupiah(p.price)})</option>`
        ).join('');

        row.innerHTML = `
            <select name="product_id[]" required>${optionsHtml}</select>
            <input type="number" name="quantity[]" min="1" value="1" required>
            <button type="button" class="btn btn-danger btn-sm" title="Hapus baris" onclick="removeKasirRow(this)">
                <i class="fa-solid fa-xmark"></i>
            </button>
        `;

        row.querySelector('select').addEventListener('change', recalculateKasirTotal);
        row.querySelector('input[type="number"]').addEventListener('input', recalculateKasirTotal);

        kasirItemsContainer.appendChild(row);
        recalculateKasirTotal();
    };

    window.removeKasirRow = function (btn) {
        const rows = kasirItemsContainer.querySelectorAll('.kasir-item-row');
        if (rows.length <= 1) return;
        btn.closest('.kasir-item-row').remove();
        recalculateKasirTotal();
    };

    addKasirItemRow();
</script>

<?php require __DIR__ . '/partials/layout_end.php'; ?>
