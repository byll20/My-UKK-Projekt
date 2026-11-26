<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('admin');

$data = rows($db,
    'SELECT l.*, u.nama, u.role FROM log_aktivitas l JOIN users u ON u.id_user = l.id_user
     ORDER BY l.id_log DESC LIMIT 200');

$judul = 'Log Aktivitas';
$aktif = 'admin/log.php';
include __DIR__ . '/../includes/header.php';
?>
<p class="hint">200 aktivitas terakhir.</p>
<div class="table-wrap">
<table>
    <tr><th>No</th><th>Waktu</th><th>User</th><th>Role</th><th>Aktivitas</th></tr>
    <?php foreach ($data as $i => $l): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e(date('d-m-Y H:i', strtotime($l['waktu']))) ?></td>
        <td><?= e($l['nama']) ?></td>
        <td><?= e(ucfirst($l['role'])) ?></td>
        <td class="wrap"><?= e($l['aktivitas']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$data): ?><tr><td colspan="5" class="empty">Belum ada aktivitas.</td></tr><?php endif; ?>
</table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
