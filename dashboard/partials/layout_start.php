<?php
/**
 * Shared layout shell (sidebar + topbar + flash banners) for Customer & Admin dashboards.
 * Expected variables before include:
 *   $pageTitle (string)
 *   $headingTitle (string)
 *   $headingSubtitle (string)
 *   $activePage (string)
 *   $roleType ('customer'|'admin')
 *   $navItems (array of ['key' => string, 'href' => string, 'icon' => string, 'label' => string])
 *   $userName (string)
 *   $userEmail (string)
 *   $topbarRightHtml (string, optional)
 *   $flashSuccess (?string, optional)
 *   $flashError (?string, optional)
 */
$avatarInitial = strtoupper(substr($userName ?? 'U', 0, 1));
$storeLabel = ($roleType === 'admin') ? 'Lihat Halaman Toko' : 'Halaman Utama';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | Bake Borneo</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="../css/dashboard.css?v=<?= filemtime(__DIR__ . '/../../css/dashboard.css') ?>">
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="dashboard-shell">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-top">
            <div class="sidebar-brand-wrap">
                <a href="../index.php" class="brand-logo">Bake <span>Borneo.</span></a>
              
            </div>

            <nav class="sidebar-nav">
                <span class="nav-section-label"><?= $roleType === 'admin' ? 'Manajemen' : 'Menu Utama' ?></span>
                <?php foreach ($navItems as $item): ?>
                    <a
                        href="<?= htmlspecialchars($item['href']) ?>"
                        class="sidebar-link <?= $activePage === $item['key'] ? 'active' : '' ?>"
                    >
                        <i class="<?= htmlspecialchars($item['icon']) ?>"></i>
                        <span><?= htmlspecialchars($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>

                <span class="nav-section-label"><?= $roleType === 'admin' ? 'Toko' : 'Lainnya' ?></span>
                <a href="../index.php" class="sidebar-link">
                    <i class="fa-solid fa-store"></i>
                    <span><?= htmlspecialchars($storeLabel) ?></span>
                </a>
            </nav>
        </div>

        <div class="sidebar-footer">
         

            <a href="../auth/logout.php" class="logout-link">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <main class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button class="mobile-menu-btn" id="mobileMenuBtn" type="button" aria-label="Buka menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="topbar-title">
                    <h1><?= htmlspecialchars($headingTitle) ?></h1>
                    <p><?= htmlspecialchars($headingSubtitle) ?></p>
                </div>
            </div>

            <?php if (!empty($topbarRightHtml)): ?>
                <div class="topbar-actions">
                    <?= $topbarRightHtml ?>
                </div>
            <?php endif; ?>
        </header>

        <?php if (!empty($flashSuccess)): ?>
            <div class="flash-banner success" id="flashSuccess">
                <div>
                    <i class="fa-solid fa-circle-check"></i>
                    <?= htmlspecialchars($flashSuccess) ?>
                </div>
                <button type="button" class="flash-close" onclick="document.getElementById('flashSuccess').remove()">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        <?php endif; ?>

        <?php if (!empty($flashError)): ?>
            <div class="flash-banner error" id="flashError">
                <div>
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($flashError) ?>
                </div>
                <button type="button" class="flash-close" onclick="document.getElementById('flashError').remove()">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        <?php endif; ?>
