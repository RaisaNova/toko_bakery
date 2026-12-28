<?php
require_once __DIR__ . '/../auth/auth_helper.php';
requireRole('admin', '../');
require_once __DIR__ . '/../database/db.php';

$result = mysqli_query($conn, 'SELECT id, name FROM categories ORDER BY name ASC');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk | Bake Borneo</title>
</head>
<body>

    <h1>Tambah Produk</h1>
    <p><a href="../dashboard/dashboard_admin.php">Kembali ke Kelola Produk</a></p>

    <form action="store.php" method="POST" enctype="multipart/form-data">

        <div>
            <label for="name">Nama Produk</label>
            <input
                type="text"
                name="name"
                id="name"
                placeholder="Masukkan nama produk"
                required
            >
        </div>

        <br>

        <div>
            <label for="category">Category Product</label>

            <select name="category" id="category">
                <option value="">-- Tanpa Kategori --</option>

                <?php if ($result): ?>
                    <?php while ($row = mysqli_fetch_assoc($result)) : ?>
                        <option value="<?= (int) $row['id']; ?>">
                            <?= htmlspecialchars($row['name']); ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>

            </select>
        </div>

        <br>

        <div>
            <label for="price">Harga Produk</label>
            <input
                type="number"
                name="price"
                id="price"
                placeholder="Masukkan harga"
                min="0"
                step="1"
                required
            >
        </div>

        <br>

        <div>
            <label for="image">Gambar Produk</label>
            <input
                type="file"
                name="image"
                id="image"
                accept="image/jpeg,image/png,image/webp,image/avif"
                required
            >
        </div>

        <br>

        <div>
            <label for="description">Deskripsi Produk</label>
            <textarea
                name="description"
                id="description"
                placeholder="Masukkan deskripsi produk"
                required
            ></textarea>
        </div>

        <br>

        <button type="submit">Simpan Produk</button>

    </form>

</body>
</html>
