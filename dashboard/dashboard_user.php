<?php
require_once __DIR__ . '/../methods/customer_init.php';

$categories = getAllCategories($conn);
$products = getAllProducts($conn);

$pageTitle = 'Menu Bakery';
$headingTitle = 'Halo, ' . $userName . '!';
$headingSubtitle = 'Pilih roti dan pastry segar buatan Bake Borneo.';
$activePage = 'catalog';
$topbarRightHtml = '
    <div class="search-box">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="productSearch" placeholder="Cari roti, kue, pastry...">
    </div>
    <a href="user_cart.php" class="btn btn-primary">
        <i class="fa-solid fa-bag-shopping"></i>
        <span>Keranjang (<span id="topbarCartCount">0</span>)</span>
    </a>
';

require __DIR__ . '/partials/layout_start.php';
?>

<section>
    <div class="panel-header">
        <div class="panel-title">
            <h2>Katalog Menu Bakery</h2>
            <p>Klik tombol <strong>Pesan</strong> untuk menambahkan menu ke keranjang Anda.</p>
        </div>
    </div>

    <div class="category-pills" id="categoryPills">
        <button type="button" class="pill-btn active" data-category="all">Semua Menu</button>
        <?php foreach ($categories as $cat): ?>
            <button type="button" class="pill-btn" data-category="<?= (int) $cat['id'] ?>">
                <?= htmlspecialchars($cat['name']) ?>
            </button>
        <?php endforeach; ?>
    </div>

    <?php if (empty($products)): ?>
        <div class="cart-empty">
            <i class="fa-solid fa-bread-slice"></i>
            <p>Belum ada produk yang tersedia saat ini.</p>
        </div>
    <?php else: ?>
        <div class="catalog-grid" id="catalogGrid">
            <?php foreach ($products as $prod): ?>
                <?php
                $imgSrc = !empty($prod['image']) ? '../' . ltrim($prod['image'], '/') : '../image/image1.avif';
                $catName = $prod['category_name'] ?: 'Artisan Bakery';
                $catId = $prod['category_id'] ? (string) (int) $prod['category_id'] : 'uncategorized';
                ?>
                <article
                    class="menu-card"
                    data-name="<?= htmlspecialchars(strtolower($prod['name'])) ?>"
                    data-category="<?= htmlspecialchars($catId) ?>"
                >
                    <div class="menu-card-img">
                        <img
                            src="<?= htmlspecialchars($imgSrc) ?>"
                            alt="<?= htmlspecialchars($prod['name']) ?>"
                            onerror="this.src='../image/image1.avif';"
                        >
                        <span class="menu-badge"><?= htmlspecialchars($catName) ?></span>
                    </div>

                    <div class="menu-card-body">
                        <div>
                            <h4><?= htmlspecialchars($prod['name']) ?></h4>
                            <p><?= htmlspecialchars($prod['description']) ?></p>
                        </div>

                        <div class="menu-card-footer">
                            <span class="menu-price">
                                Rp<?= number_format((float) $prod['price'], 0, ',', '.') ?>
                            </span>
                            <button
                                type="button"
                                class="btn btn-primary btn-sm add-to-cart-btn"
                                data-id="<?= (int) $prod['id'] ?>"
                                data-name="<?= htmlspecialchars($prod['name']) ?>"
                                data-price="<?= (int) $prod['price'] ?>"
                            >
                                <i class="fa-solid fa-plus"></i>
                                Pesan
                            </button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<script>
    const searchInput = document.getElementById('productSearch');
    const categoryPills = document.querySelectorAll('#categoryPills .pill-btn');
    const menuCards = document.querySelectorAll('#catalogGrid .menu-card');
    let selectedCategory = 'all';

    function filterProducts() {
        const keyword = searchInput.value.trim().toLowerCase();
        menuCards.forEach((card) => {
            const name = card.dataset.name || '';
            const category = card.dataset.category || '';
            const matchesKeyword = name.includes(keyword);
            const matchesCategory = selectedCategory === 'all' || category === selectedCategory;
            card.style.display = matchesKeyword && matchesCategory ? 'flex' : 'none';
        });
    }

    searchInput.addEventListener('input', filterProducts);

    categoryPills.forEach((pill) => {
        pill.addEventListener('click', () => {
            categoryPills.forEach((p) => p.classList.remove('active'));
            pill.classList.add('active');
            selectedCategory = pill.dataset.category;
            filterProducts();
        });
    });

    const storageKey = 'bake_borneo_cart_<?= $userId ?>';
    const topbarCartCountEl = document.getElementById('topbarCartCount');

    function getCart() {
        try {
            return JSON.parse(localStorage.getItem(storageKey)) || [];
        } catch (e) {
            return [];
        }
    }

    function updateCartCount() {
        const cart = getCart();
        const totalItems = cart.reduce((sum, item) => sum + item.qty, 0);
        topbarCartCountEl.textContent = totalItems;
    }

    document.querySelectorAll('.add-to-cart-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = Number(btn.dataset.id);
            const name = btn.dataset.name;
            const price = Number(btn.dataset.price);

            const cart = getCart();
            const existing = cart.find((item) => item.id === id);
            if (existing) {
                existing.qty += 1;
            } else {
                cart.push({ id, name, price, qty: 1 });
            }
            localStorage.setItem(storageKey, JSON.stringify(cart));
            updateCartCount();

            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<i class="fa-solid fa-check"></i> Ditambah';
            setTimeout(() => {
                btn.innerHTML = originalHtml;
            }, 900);
        });
    });

    updateCartCount();
</script>

<?php require __DIR__ . '/partials/layout_end.php'; ?>
