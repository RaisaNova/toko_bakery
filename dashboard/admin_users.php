<?php
require_once __DIR__ . '/../methods/admin_init.php';

$usersSummary = getUsersSummary($conn);
$users = $usersSummary['users'];
$customerCount = $usersSummary['customerCount'];
$adminCount = $usersSummary['adminCount'];

$pageTitle = 'Daftar Pengguna';
$headingTitle = 'Daftar Pengguna';
$headingSubtitle = 'Kelola hak akses akun customer dan administrator Bake Borneo.';
$activePage = 'users';
$topbarRightHtml = '';

require __DIR__ . '/partials/layout_start.php';
?>

<section class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <h2>Pengguna Terdaftar</h2>
            <p>Total <?= $customerCount ?> customer dan <?= $adminCount ?> admin.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Pengguna</th>
                    <th>Role</th>
                    <th>Ubah Role</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <?php
                    $isSelf = ((int) $u['id'] === $adminId);
                    $nextRole = ($u['role'] === 'admin') ? 'customer' : 'admin';
                    ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($u['name']) ?></strong>
                            <div style="font-size: 12px; color: var(--text);"><?= htmlspecialchars($u['email']) ?></div>
                        </td>
                        <td>
                            <span class="badge <?= $u['role'] === 'admin' ? 'badge-dark' : 'badge-green' ?>">
                                <?= htmlspecialchars(ucfirst($u['role'])) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($isSelf): ?>
                                <span style="font-size: 12px; color: var(--text-muted);">Akun Anda</span>
                            <?php else: ?>
                                <form action="../methods/admin_actions.php" method="POST" onsubmit="return confirm('Ubah role <?= htmlspecialchars(addslashes($u['name'])) ?> menjadi <?= $nextRole ?>?');">
                                    <input type="hidden" name="action" value="toggle_user_role">
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <input type="hidden" name="new_role" value="<?= $nextRole ?>">
                                    <button type="submit" class="btn btn-outline btn-sm">
                                        Jadikan <?= ucfirst($nextRole) ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/partials/layout_end.php'; ?>
