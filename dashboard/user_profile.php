<?php
require_once __DIR__ . '/../methods/customer_init.php';

$pageTitle = 'Profil Akun';
$headingTitle = 'Profil Akun Anda';
$headingSubtitle = 'Informasi akun customer yang sedang login di Bake Borneo.';
$activePage = 'profile';
$topbarRightHtml = '';

require __DIR__ . '/partials/layout_start.php';
?>

<section class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <h2>Detail Akun Customer</h2>
            <p>Data identitas akun Anda saat ini.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <tbody>
                <tr>
                    <th style="width: 220px;">Nama Lengkap</th>
                    <td><strong><?= htmlspecialchars($userName) ?></strong></td>
                </tr>
                <tr>
                    <th>Email</th>
                    <td><?= htmlspecialchars($userEmail) ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/partials/layout_end.php'; ?>
