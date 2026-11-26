<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('admin');

if (is_post()) {
    csrf_check();
    $id = (int)post('id');
    try {
        hapus_peminjaman($db, $id);
        catat_log($db, $me['id'], 'Hapus peminjaman #' . $id);
        flash('Data peminjaman berhasil dihapus.');
    } catch (AppError $e) {
        flash($e->getMessage(), 'bad');
    }
    redirect('admin/peminjaman.php');
}

$data = rows($db,
    "SELECT p.*, u.nama AS peminjam,
            GROUP_CONCAT(CONCAT(a.nama_alat, ' x', d.jumlah) SEPARATOR ', ') AS barang
     FROM peminjaman p
     JOIN users u ON u.id_user = p.id_peminjam
     LEFT JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
     LEFT JOIN alat a ON a.id_alat = d.id_alat
     GROUP BY p.id_peminjaman
     ORDER BY p.id_peminjaman DESC");

$judul = 'Data Peminjaman';
$aktif = 'admin/peminjaman.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <span class="hint"><?= count($data) ?> data</span>
    <a class="btn green" href="<?= e(url('admin/peminjaman_form.php')) ?>">+ Tambah</a>
</div>
<div class="table-wrap">
<table>
    <tr><th>No</th><th>Peminjam</th><th>Alat</th><th>Tgl pinjam</th><th>Rencana kembali</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($data as $i => $p): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($p['peminjam']) ?></td>
        <td><?= e($p['barang']) ?></td>
        <td><?= tgl($p['tgl_pinjam']) ?></td>
        <td><?= tgl($p['tgl_rencana_kembali']) ?></td>
        <td><?= badge_status($p['status']) ?></td>
        <td class="act">
            <form method="post" class="inline" data-confirm="Apakah Anda yakin ingin menghapus data peminjaman ini?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id_peminjaman'] ?>">
                <button class="btn red sm" type="submit">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$data): ?><tr><td colspan="7" class="empty">Belum ada data peminjaman.</td></tr><?php endif; ?>
</table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
