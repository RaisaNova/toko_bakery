<?php
require_once __DIR__ . '/../methods/customer_init.php';

$pageTitle = 'Keranjang Saya';
$headingTitle = 'Keranjang & Checkout';
$headingSubtitle = 'Periksa pesanan Anda dan selesaikan transaksi langsung melalui website.';
$activePage = 'cart';
$topbarRightHtml = '
    <a href="dashboard_user.php" class="btn btn-outline">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Kembali ke Menu</span>
    </a>
';

require __DIR__ . '/partials/layout_start.php';
?>

<section class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <h2>Daftar Item &amp; Checkout Pesanan</h2>
            <p>Pesanan yang dibuat akan langsung masuk ke riwayat transaksi Anda dan diverifikasi oleh admin.</p>
        </div>
        <button type="button" id="clearCartBtn" class="btn btn-outline btn-sm" style="display: none;">
            <i class="fa-regular fa-trash-can"></i>
            <span>Kosongkan Keranjang</span>
        </button>
    </div>

    <div class="checkout-stack">
        <div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Harga</th>
                            <th>Jumlah</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody id="cartItemsBody"></tbody>
                </table>
            </div>

            <div class="cart-summary-row" style="margin-top: 12px; margin-bottom: 0;">
                <span>Total Pembayaran</span>
                <strong id="cartTotal">Rp0</strong>
            </div>
        </div>

        <form action="../methods/customer_actions.php" method="POST" enctype="multipart/form-data" id="checkoutForm" class="form-grid" style="border-top: 1px solid var(--border); padding-top: 20px;">
            <input type="hidden" name="action" value="create_order">
            <input type="hidden" name="items_json" id="itemsJsonInput" value="[]">

            <div class="form-field">
                <label for="payment_method">Metode Pembayaran</label>
                <select name="payment_method" id="payment_method" required>
                    <option value="transfer">Transfer Bank (BCA / BRI / Mandiri)</option>
                    <option value="qris">QRIS Bake Borneo</option>
                    <option value="cod">COD / Bayar di Tempat</option>
                </select>
            </div>

            <div class="payment-info-box" id="paymentInstructionBox">
                <strong>Instruksi Transfer Bank:</strong> BCA <strong>1234-567-890</strong> a.n. <strong>Bake Borneo Bakery</strong>. Unggah bukti transfer di bawah ini.
            </div>

            <div class="form-field" id="proofFieldGroup">
                <label for="payment_proof">Upload Bukti Pembayaran <span style="color: var(--danger-text);">*</span></label>
                <input type="file" id="payment_proof" name="payment_proof" accept="image/jpeg,image/png,image/webp,image/avif" required>
            </div>

            <div class="form-field">
                <label for="customer_note">Catatan / Alamat Pengiriman / Jam Ambil</label>
                <textarea id="customer_note" name="customer_note" placeholder="Contoh: Ambil jam 15.00 atau kirim ke Jl. Mulawarman No. 12"></textarea>
            </div>

            <div>
                <button type="submit" id="submitOrderBtn" class="btn btn-primary" disabled>
                    <i class="fa-solid fa-bag-shopping"></i>
                    <span>Buat Pesanan Sekarang</span>
                </button>
            </div>
        </form>
    </div>
</section>

<script>
    const storageKey = 'bake_borneo_cart_<?= $userId ?>';
    let cart = [];

    try {
        cart = JSON.parse(localStorage.getItem(storageKey)) || [];
    } catch (e) {
        cart = [];
    }

    const cartItemsBody = document.getElementById('cartItemsBody');
    const cartTotalEl = document.getElementById('cartTotal');
    const submitOrderBtn = document.getElementById('submitOrderBtn');
    const clearCartBtn = document.getElementById('clearCartBtn');
    const itemsJsonInput = document.getElementById('itemsJsonInput');
    const checkoutForm = document.getElementById('checkoutForm');
    const paymentMethodSelect = document.getElementById('payment_method');
    const paymentInstructionBox = document.getElementById('paymentInstructionBox');
    const proofFieldGroup = document.getElementById('proofFieldGroup');
    const paymentProofInput = document.getElementById('payment_proof');

    function formatRupiah(amount) {
        return 'Rp' + Number(amount).toLocaleString('id-ID');
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function saveCart() {
        localStorage.setItem(storageKey, JSON.stringify(cart));
    }

    function updatePaymentInstruction() {
        const method = paymentMethodSelect.value;
        if (method === 'transfer') {
            paymentInstructionBox.innerHTML = '<strong>Instruksi Transfer Bank:</strong> BCA <strong>1234-567-890</strong> a.n. <strong>Bake Borneo Bakery</strong>. Wajib unggah bukti transfer sebelum membuat pesanan.';
            proofFieldGroup.style.display = 'flex';
            paymentProofInput.required = true;
        } else if (method === 'qris') {
            paymentInstructionBox.innerHTML = '<strong>Instruksi QRIS Bake Borneo:</strong> Scan QRIS atas nama <strong>Bake Borneo</strong>, lalu wajib unggah screenshot bukti pembayaran.';
            proofFieldGroup.style.display = 'flex';
            paymentProofInput.required = true;
        } else {
            paymentInstructionBox.innerHTML = '<strong>COD / Bayar di Tempat:</strong> Pembayaran dilakukan saat pesanan diambil di toko atau diterima oleh kurir.';
            proofFieldGroup.style.display = 'none';
            paymentProofInput.required = false;
            paymentProofInput.value = '';
        }
    }

    paymentMethodSelect.addEventListener('change', updatePaymentInstruction);

    function renderCart() {
        const totalPrice = cart.reduce((sum, item) => sum + item.price * item.qty, 0);
        cartTotalEl.textContent = formatRupiah(totalPrice);
        itemsJsonInput.value = JSON.stringify(cart.map((item) => ({ id: item.id, qty: item.qty })));

        if (cart.length === 0) {
            cartItemsBody.innerHTML = `
                <tr>
                    <td colspan="4" style="text-align: center; padding: 28px; color: var(--text-muted);">
                        Keranjang Anda masih kosong. Silakan pilih menu di <a href="dashboard_user.php" style="color: var(--primary); font-weight: 700;">Menu Bakery</a>.
                    </td>
                </tr>
            `;
            submitOrderBtn.disabled = true;
            clearCartBtn.style.display = 'none';
            return;
        }

        submitOrderBtn.disabled = false;
        clearCartBtn.style.display = 'inline-flex';

        cartItemsBody.innerHTML = cart.map((item) => `
            <tr>
                <td><strong>${escapeHtml(item.name)}</strong></td>
                <td>${formatRupiah(item.price)}</td>
                <td>
                    <div class="cart-qty-controls">
                        <button type="button" class="qty-btn" onclick="updateQty(${item.id}, -1)">-</button>
                        <span style="font-size: 13px; font-weight: 600; min-width: 22px; text-align: center;">${item.qty}</span>
                        <button type="button" class="qty-btn" onclick="updateQty(${item.id}, 1)">+</button>
                    </div>
                </td>
                <td><strong>${formatRupiah(item.price * item.qty)}</strong></td>
            </tr>
        `).join('');
    }

    window.updateQty = function (id, delta) {
        const idx = cart.findIndex((item) => item.id === id);
        if (idx === -1) return;
        cart[idx].qty += delta;
        if (cart[idx].qty <= 0) {
            cart.splice(idx, 1);
        }
        saveCart();
        renderCart();
    };

    clearCartBtn.addEventListener('click', () => {
        cart = [];
        saveCart();
        renderCart();
    });

    checkoutForm.addEventListener('submit', (e) => {
        if (cart.length === 0) {
            e.preventDefault();
            return;
        }
        const method = paymentMethodSelect.value;
        if ((method === 'transfer' || method === 'qris') && paymentProofInput.files.length === 0) {
            e.preventDefault();
            alert('Untuk metode Transfer Bank atau QRIS, bukti pembayaran wajib diunggah.');
            paymentProofInput.focus();
            return;
        }
        itemsJsonInput.value = JSON.stringify(cart.map((item) => ({ id: item.id, qty: item.qty })));
    });

    updatePaymentInstruction();
    renderCart();
</script>

<?php require __DIR__ . '/partials/layout_end.php'; ?>
