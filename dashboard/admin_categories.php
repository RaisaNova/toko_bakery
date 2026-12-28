<?php
require_once __DIR__ . '/../methods/admin_init.php';

$categories = getCategoriesWithCount($conn);
$oldCategoryName = $_SESSION['old_category_name'] ?? '';
unset($_SESSION['old_category_name']);

$totalCategories = count($categories);
$pageTitle = 'Kelola Kategori';
$headingTitle = 'Kelola Kategori Bakery';
$headingSubtitle = 'Daftar kategori seperti Bread, Pastry, Cake, atau Cookies.';
$activePage = 'categories';


require __DIR__ . '/partials/layout_start.php';
?>

<section class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <h2>Kategori Bakery</h2>
            <p>Kategori digunakan untuk mengelompokkan menu di toko dan dashboard customer.</p>
        </div>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addCategoryModal')">
            <i class="fa-solid fa-plus"></i>
            <span>Kategori Baru</span>
        </button>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nama Kategori</th>
                    <th>Jumlah Produk</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categories)): ?>
                    <tr>
                        <td colspan="3" style="text-align: center; padding: 28px; color: var(--text-muted);">
                            Belum ada kategori bakery. Klik <strong>Tambah Kategori</strong> untuk membuat kategori pertama.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($cat['name']) ?></strong></td>
                            <td><span class="badge badge-brown"><?= (int) $cat['product_count'] ?> produk</span></td>
                            <td>
                                <form action="../methods/admin_actions.php" method="POST" onsubmit="return confirm('Hapus kategori <?= htmlspecialchars(addslashes($cat['name'])) ?>?');">
                                    <input type="hidden" name="action" value="delete_category">
                                    <input type="hidden" name="category_id" value="<?= (int) $cat['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="fa-regular fa-trash-can"></i>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- ADD CATEGORY MODAL -->
<div class="modal-backdrop" id="addCategoryModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Tambah Kategori Bakery</h3>
            <button type="button" class="modal-close" onclick="closeModal('addCategoryModal')" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="../methods/admin_actions.php" method="POST" class="form-grid">
            <input type="hidden" name="action" value="add_category">

            <div class="form-field">
                <label for="category_name">Nama Kategori</label>
                <input
                    type="text"
                    id="category_name"
                    name="category_name"
                    value="<?= htmlspecialchars($oldCategoryName) ?>"
                    maxlength="100"
                    placeholder="Contoh: Pastry, Bread, Cake, Cookies"
                    required
                >
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('addCategoryModal')">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Kategori</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) {
        const modal = document.getElementById(id);
        modal.classList.add('open');
        const input = modal.querySelector('input[type="text"]');
        if (input) {
            setTimeout(() => input.focus(), 50);
        }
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

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop.open').forEach((modal) => {
                modal.classList.remove('open');
            });
        }
    });
</script>

<?php require __DIR__ . '/partials/layout_end.php'; ?>
