<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('peminjam');

$today = date('Y-m-d');
$sqlPinjam =
    "SELECT p.*, GROUP_CONCAT(CONCAT(a.nama_alat, ' x', d.jumlah) SEPARATOR ', ') AS barang
     FROM peminjaman p
     LEFT JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
     LEFT JOIN alat a ON a.id_alat = d.id_alat
     WHERE p.id_peminjam = ? AND p.status = 'dipinjam' %s
     GROUP BY p.id_peminjaman
     ORDER BY p.tgl_rencana_kembali";

if (is_post()) {
    csrf_check();
    $id = (int)post('id');
    // Pastikan peminjaman ini memang milik user yang login.
    $milik = one($db, "SELECT id_peminjaman FROM peminjaman WHERE id_peminjaman = ? AND id_peminjam = ?", [$id, $me['id']]);
    try {
        if (!$milik) {
            throw new AppError('Data peminjaman tidak ditemukan.');
        }
        $hasil = proses_pengembalian($db, $id, $today, 'baik');
        catat_log($db, $me['id'], 'Kembalikan alat peminjaman #' . $id);
        flash($hasil['hari'] > 0
            ? 'Alat dikembalikan. Terlambat ' . $hasil['hari'] . ' hari, denda ' . rupiah($hasil['denda']) . '.'
            : 'Alat berhasil dikembalikan tepat waktu. Terima kasih!');
    } catch (AppError $e) {
        flash($e->getMessage(), 'bad');
    }
    redirect('peminjam/pengembalian.php');
}

// Halaman konfirmasi sebelum mengembalikan
$konfirmasi = null;
if (!empty($_GET['konfirmasi'])) {
    $r = rows($db, sprintf($sqlPinjam, 'AND p.id_peminjaman = ?'), [$me['id'], (int)$_GET['konfirmasi']]);
    $konfirmasi = $r[0] ?? null;
}

$aktifPinjam = rows($db, sprintf($sqlPinjam, ''), [$me['id']]);
$selesai = rows($db,
    "SELECT g.*, GROUP_CONCAT(CONCAT(a.nama_alat, ' x', d.jumlah) SEPARATOR ', ') AS barang
     FROM pengembalian g
     JOIN peminjaman p ON p.id_peminjaman = g.id_peminjaman
     LEFT JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
     LEFT JOIN alat a ON a.id_alat = d.id_alat
     WHERE p.id_peminjam = ?
     GROUP BY g.id_pengembalian
     ORDER BY g.id_pengembalian DESC", [$me['id']]);

$judul = 'Pengembalian Alat';
$aktif = 'peminjam/pengembalian.php';
include __DIR__ . '/../includes/header.php';
?>
<?php if ($konfirmasi):
    $hari = hari_terlambat($konfirmasi['tgl_rencana_kembali'], $today); ?>
<div class="card confirm" style="margin-left:auto;margin-right:auto">
    <h2>Kembalikan alat ini?</h2>
    <p><strong><?= e($konfirmasi['barang']) ?></strong><br>
       Rencana kembali: <?= tgl($konfirmasi['tgl_rencana_kembali']) ?></p>
    <?php if ($hari > 0): ?>
        <p class="alert bad">Terlambat <?= $hari ?> hari. Denda: <strong><?= e(rupiah(hitung_denda($hari))) ?></strong></p>
    <?php else: ?>
        <p class="alert ok">Tepat waktu, tidak ada denda.</p>
    <?php endif; ?>
    <form method="post" class="form-actions">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$konfirmasi['id_peminjaman'] ?>">
        <a class="btn red" href="<?= e(url('peminjam/pengembalian.php')) ?>">Batal</a>
        <button class="btn green" type="submit">Kembalikan</button>
    </form>
</div>
<?php endif; ?>

<h2 style="margin-bottom:10px">Alat yang sedang saya pinjam</h2>
<div class="table-wrap" style="margin-bottom:24px">
<table>
    <tr><th>No</th><th>Alat</th><th>Tgl pinjam</th><th>Rencana kembali</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($aktifPinjam as $i => $p):
        $hari = hari_terlambat($p['tgl_rencana_kembali'], $today); ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($p['barang']) ?></td>
        <td><?= tgl($p['tgl_pinjam']) ?></td>
        <td><?= tgl($p['tgl_rencana_kembali']) ?></td>
        <td><?= $hari > 0 ? '<span class="badge bad">Terlambat ' . $hari . ' hari</span>' : '<span class="badge info">Dipinjam</span>' ?></td>
        <td><a class="btn blue sm" href="<?= e(url('peminjam/pengembalian.php?konfirmasi=' . $p['id_peminjaman'])) ?>">Kembalikan</a></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$aktifPinjam): ?><tr><td colspan="6" class="empty">Tidak ada alat yang sedang dipinjam.</td></tr><?php endif; ?>
</table>
</div>

<h2 style="margin-bottom:10px">Riwayat pengembalian</h2>
<div class="table-wrap">
<table>
    <tr><th>No</th><th>Alat</th><th>Tgl kembali</th><th>Terlambat</th><th>Denda</th></tr>
    <?php foreach ($selesai as $i => $g): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($g['barang']) ?></td>
        <td><?= tgl($g['tgl_kembali']) ?></td>
        <td><?= (int)$g['hari_terlambat'] ?> hari</td>
        <td><?= e(rupiah((int)$g['denda'])) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$selesai): ?><tr><td colspan="5" class="empty">Belum ada riwayat pengembalian.</td></tr><?php endif; ?>
</table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
