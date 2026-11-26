<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('petugas');

if (is_post()) {
    csrf_check();
    $id   = (int)post('id');
    $aksi = post('aksi');
    try {
        if ($aksi === 'setuju') {
            setujui_peminjaman($db, $id, $me['id']);
            catat_log($db, $me['id'], 'Setujui peminjaman #' . $id);
            flash('Peminjaman disetujui, stok alat berkurang.');
        } elseif ($aksi === 'tolak') {
            tolak_peminjaman($db, $id, $me['id']);
            catat_log($db, $me['id'], 'Tolak peminjaman #' . $id);
            flash('Peminjaman ditolak.');
        } elseif ($aksi === 'serahkan') {
            serahkan_alat($db, $id);
            catat_log($db, $me['id'], 'Serahkan alat peminjaman #' . $id);
            flash('Alat diserahkan, status menjadi dipinjam.');
        }
    } catch (AppError $e) {
        flash($e->getMessage(), 'bad');
    }
    redirect('petugas/persetujuan.php');
}

$sql = "SELECT p.*, u.nama AS peminjam,
               GROUP_CONCAT(CONCAT(a.nama_alat, ' x', d.jumlah) SEPARATOR ', ') AS barang
        FROM peminjaman p
        JOIN users u ON u.id_user = p.id_peminjam
        LEFT JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
        LEFT JOIN alat a ON a.id_alat = d.id_alat
        WHERE p.status = ?
        GROUP BY p.id_peminjaman
        ORDER BY p.id_peminjaman";
$menunggu = rows($db, $sql, ['menunggu']);
$siap     = rows($db, $sql, ['disetujui']);

$judul = 'Persetujuan Peminjaman';
$aktif = 'petugas/persetujuan.php';
include __DIR__ . '/../includes/header.php';
?>
<h2 style="margin-bottom:10px">Pengajuan masuk</h2>
<div class="table-wrap" style="margin-bottom:24px">
<table>
    <tr><th>No</th><th>Peminjam</th><th>Alat</th><th>Diajukan</th><th>Tgl pinjam</th><th>Rencana kembali</th><th>Aksi</th></tr>
    <?php foreach ($menunggu as $i => $p): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($p['peminjam']) ?></td>
        <td><?= e($p['barang']) ?></td>
        <td><?= tgl($p['tgl_pengajuan']) ?></td>
        <td><?= tgl($p['tgl_pinjam']) ?></td>
        <td><?= tgl($p['tgl_rencana_kembali']) ?></td>
        <td class="act">
            <form method="post" class="inline" data-confirm="Apakah Anda yakin ingin menyetujui peminjaman ini?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id_peminjaman'] ?>"><input type="hidden" name="aksi" value="setuju">
                <button class="btn green sm" type="submit">Setuju</button>
            </form>
            <form method="post" class="inline" data-confirm="Apakah Anda yakin ingin menolak peminjaman ini?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id_peminjaman'] ?>"><input type="hidden" name="aksi" value="tolak">
                <button class="btn red sm" type="submit">Tolak</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$menunggu): ?><tr><td colspan="7" class="empty">Tidak ada pengajuan yang menunggu.</td></tr><?php endif; ?>
</table>
</div>

<h2 style="margin-bottom:10px">Disetujui, menunggu diserahkan</h2>
<div class="table-wrap">
<table>
    <tr><th>No</th><th>Peminjam</th><th>Alat</th><th>Rencana kembali</th><th>Aksi</th></tr>
    <?php foreach ($siap as $i => $p): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($p['peminjam']) ?></td>
        <td><?= e($p['barang']) ?></td>
        <td><?= tgl($p['tgl_rencana_kembali']) ?></td>
        <td class="act">
            <form method="post" class="inline" data-confirm="Alat sudah diserahkan ke peminjam?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id_peminjaman'] ?>"><input type="hidden" name="aksi" value="serahkan">
                <button class="btn blue sm" type="submit">Serahkan alat</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$siap): ?><tr><td colspan="5" class="empty">Tidak ada.</td></tr><?php endif; ?>
</table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
