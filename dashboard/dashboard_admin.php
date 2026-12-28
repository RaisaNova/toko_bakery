<?php
require_once __DIR__ . '/../methods/admin_init.php';

$categories = getAllCategories($conn);
$products = getAllProducts($conn);

$totalProducts = count($products);
$pageTitle = 'Kelola Produk';
$headingTitle = 'Kelola Produk Bakery';
$headingSubtitle = 'Tambah, edit, dan hapus produk yang tampil di toko Bake Borneo.';
$activePage = 'products';
$topbarRightHtml = '
    <div class="search-box">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="adminProductSearch" placeholder="Cari produk bakery...">
    </div>
    <button type="button" class="btn btn-primary" onclick="openModal(\'addProductModal\')">
        <i class="fa-solid fa-plus"></i>
        <span>Tambah Produk</span>
    </button>
';

require __DIR__ . '/partials/layout_start.php';
?>

<section class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <h2>Daftar Produk Bakery</h2>
            <p>Semua produk yang tampil di halaman utama dan dashboard customer.</p>
        </div>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addProductModal')">
            <i class="fa-solid fa-plus"></i>
            <span>Produk Baru</span>
        </button>
    </div>

    <div class="table-responsive">
        <table class="data-table" id="adminProductsTable">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Deskripsi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 32px; color: var(--text-muted);">
                            Belum ada produk. Klik tombol <strong>Tambah Produk</strong> untuk menambahkan menu pertama.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $prod): ?>
                        <?php
                        $imgSrc = !empty($prod['image']) ? '../' . ltrim($prod['image'], '/') : '../image/image1.avif';
                        $catLabel = $prod['category_name'] ?: 'Tanpa Kategori';
                        ?>
                        <tr data-name="<?= htmlspecialchars(strtolower($prod['name'])) ?>">
                            <td>
                                <div class="table-product-cell">
                                    <img
                                        src="<?= htmlspecialchars($imgSrc) ?>"
                                        alt="<?= htmlspecialchars($prod['name']) ?>"
                                        class="table-thumb"
                                        onerror="this.src='../image/image1.avif';"
                                    >
                                    <div>
                                        <strong><?= htmlspecialchars($prod['name']) ?></strong>
                                        <div style="font-size: 11px; color: var(--text-muted);">ID #<?= (int) $prod['id'] ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-brown"><?= htmlspecialchars($catLabel) ?></span>
                            </td>
                            <td style="font-weight: 700; white-space: nowrap;">
                                Rp<?= number_format((float) $prod['price'], 0, ',', '.') ?>
                            </td>
                            <td style="max-width: 280px; color: var(--text);">
                                <?= htmlspecialchars(mb_strimwidth($prod['description'], 0, 80, '...')) ?>
                            </td>
                            <td>
                                <div class="action-group">
                                    <button
                                        type="button"
                                        class="btn btn-outline btn-sm edit-product-btn"
                                        data-id="<?= (int) $prod['id'] ?>"
                                        data-name="<?= htmlspecialchars($prod['name']) ?>"
                                        data-price="<?= (int) $prod['price'] ?>"
                                        data-category="<?= $prod['category_id'] ? (int) $prod['category_id'] : '' ?>"
                                        data-description="<?= htmlspecialchars($prod['description']) ?>"
                                    >
                                        <i class="fa-regular fa-pen-to-square"></i>
                                        <span>Edit</span>
                                    </button>

                                    <form action="../methods/admin_actions.php" method="POST" onsubmit="return confirm('Hapus produk <?= htmlspecialchars(addslashes($prod['name'])) ?>?');">
                                        <input type="hidden" name="action" value="delete_product">
                                        <input type="hidden" name="product_id" value="<?= (int) $prod['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <i class="fa-regular fa-trash-can"></i>
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- ADD PRODUCT MODAL -->
<div class="modal-backdrop" id="addProductModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Tambah Produk Bakery</h3>
            <button type="button" class="modal-close" onclick="closeModal('addProductModal')" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="../methods/admin_actions.php" method="POST" enctype="multipart/form-data" class="form-grid">
            <input type="hidden" name="action" value="add_product">

            <div class="form-field">
                <label for="addName">Nama Produk</label>
                <input type="text" id="addName" name="name" placeholder="Contoh: Butter Croissant" required>
            </div>

            <div class="form-field">
                <label for="addCategory">Kategori</label>
                <select id="addCategory" name="category_id">
                    <option value="">-- Tanpa Kategori --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-field">
                <label for="addPrice">Harga (Rp)</label>
                <input type="number" id="addPrice" name="price" min="0" step="1" placeholder="25000" required>
            </div>

            <div class="form-field">
                <label for="addImage">Gambar Produk (JPG, PNG, WEBP, AVIF maks 2MB)</label>
                <input type="file" id="addImage" name="image" accept="image/jpeg,image/png,image/webp,image/avif" required>
            </div>

            <div class="form-field">
                <label for="addDescription">Deskripsi</label>
                <textarea id="addDescription" name="description" placeholder="Deskripsi singkat produk..." required></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('addProductModal')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Produk</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT PRODUCT MODAL -->
<div class="modal-backdrop" id="editProductModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Edit Produk Bakery</h3>
            <button type="button" class="modal-close" onclick="closeModal('editProductModal')" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="../methods/admin_actions.php" method="POST" enctype="multipart/form-data" class="form-grid">
            <input type="hidden" name="action" value="edit_product">
            <input type="hidden" name="product_id" id="editId">

            <div class="form-field">
                <label for="editName">Nama Produk</label>
                <input type="text" id="editName" name="name" required>
            </div>

            <div class="form-field">
                <label for="editCategory">Kategori</label>
                <select id="editCategory" name="category_id">
                    <option value="">-- Tanpa Kategori --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-field">
                <label for="editPrice">Harga (Rp)</label>
                <input type="number" id="editPrice" name="price" min="0" step="1" required>
            </div>

            <div class="form-field">
                <label for="editImage">Ganti Gambar (Opsional)</label>
                <input type="file" id="editImage" name="image" accept="image/jpeg,image/png,image/webp,image/avif">
            </div>

            <div class="form-field">
                <label for="editDescription">Deskripsi</label>
                <textarea id="editDescription" name="description" required></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('editProductModal')">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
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

    document.querySelectorAll('.edit-product-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.getElementById('editId').value = btn.dataset.id;
            document.getElementById('editName').value = btn.dataset.name;
            document.getElementById('editPrice').value = btn.dataset.price;
            document.getElementById('editCategory').value = btn.dataset.category;
            document.getElementById('editDescription').value = btn.dataset.description;
            openModal('editProductModal');
        });
    });

    const searchInput = document.getElementById('adminProductSearch');
    const productRows = document.querySelectorAll('#adminProductsTable tbody tr[data-name]');

    searchInput.addEventListener('input', () => {
        const keyword = searchInput.value.trim().toLowerCase();
        productRows.forEach((row) => {
            const name = row.dataset.name || '';
            row.style.display = name.includes(keyword) ? '' : 'none';
        });
    });
</script>

<?php require __DIR__ . '/partials/layout_end.php'; ?>
