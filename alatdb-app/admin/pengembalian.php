<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('admin');

if (is_post()) {
    csrf_check();
    $id = (int)post('id');
    try {
        hapus_pengembalian($db, $id);
        catat_log($db, $me['id'], 'Hapus pengembalian #' . $id);
        flash('Data pengembalian dihapus. Peminjaman kembali berstatus dipinjam.');
    } catch (AppError $e) {
        flash($e->getMessage(), 'bad');
    }
    redirect('admin/pengembalian.php');
}

$data = rows($db,
    "SELECT g.*, p.tgl_rencana_kembali, u.nama AS peminjam,
            GROUP_CONCAT(CONCAT(a.nama_alat, ' x', d.jumlah) SEPARATOR ', ') AS barang
     FROM pengembalian g
     JOIN peminjaman p ON p.id_peminjaman = g.id_peminjaman
     JOIN users u ON u.id_user = p.id_peminjam
     LEFT JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
     LEFT JOIN alat a ON a.id_alat = d.id_alat
     GROUP BY g.id_pengembalian
     ORDER BY g.id_pengembalian DESC");

$judul = 'Data Pengembalian';
$aktif = 'admin/pengembalian.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <span class="hint"><?= count($data) ?> data</span>
    <a class="btn green" href="<?= e(url('admin/pengembalian_form.php')) ?>">+ Tambah</a>
</div>
<div class="table-wrap">
<table>
    <tr><th>No</th><th>Peminjam</th><th>Alat</th><th>Rencana kembali</th><th>Tgl kembali</th><th>Terlambat</th><th>Denda</th><th>Kondisi</th><th>Aksi</th></tr>
    <?php foreach ($data as $i => $g): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($g['peminjam']) ?></td>
        <td><?= e($g['barang']) ?></td>
        <td><?= tgl($g['tgl_rencana_kembali']) ?></td>
        <td><?= tgl($g['tgl_kembali']) ?></td>
        <td><?= (int)$g['hari_terlambat'] ?> hari</td>
        <td><?= rupiah((int)$g['denda']) ?></td>
        <td><?= e(ucfirst($g['kondisi_kembali'])) ?></td>
        <td class="act">
            <form method="post" class="inline" data-confirm="Apakah Anda yakin ingin menghapus data pengembalian ini?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$g['id_pengembalian'] ?>">
                <button class="btn red sm" type="submit">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$data): ?><tr><td colspan="9" class="empty">Belum ada data pengembalian.</td></tr><?php endif; ?>
</table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
