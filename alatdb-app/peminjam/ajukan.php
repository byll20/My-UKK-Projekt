<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('peminjam');

$alat = rows($db, "SELECT id_alat, nama_alat, stok FROM alat WHERE stok > 0 AND kondisi <> 'rusak berat' ORDER BY nama_alat");
$f = [
    'id_alat'     => (string)(int)($_GET['id_alat'] ?? 0),
    'jumlah'      => '1',
    'tgl_pinjam'  => date('Y-m-d'),
    'tgl_rencana' => date('Y-m-d', strtotime('+3 days')),
];
$error = '';
if (is_post()) {
    csrf_check();
    foreach ($f as $k => $_) {
        $f[$k] = post($k);
    }
    try {
        if ($f['tgl_pinjam'] < date('Y-m-d')) {
            throw new AppError('Tanggal pinjam tidak boleh sebelum hari ini.');
        }
        buat_peminjaman($db, $me['id'], (int)$f['id_alat'], (int)$f['jumlah'], $f['tgl_pinjam'], $f['tgl_rencana'], 'menunggu', null);
        catat_log($db, $me['id'], 'Ajukan peminjaman alat #' . (int)$f['id_alat']);
        flash('Pengajuan terkirim. Tunggu persetujuan petugas.');
        redirect('peminjam/ajukan.php');
    } catch (AppError $e) {
        $error = $e->getMessage();
    }
}

$riwayat = rows($db,
    "SELECT p.*, GROUP_CONCAT(CONCAT(a.nama_alat, ' x', d.jumlah) SEPARATOR ', ') AS barang
     FROM peminjaman p
     LEFT JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
     LEFT JOIN alat a ON a.id_alat = d.id_alat
     WHERE p.id_peminjam = ?
     GROUP BY p.id_peminjaman
     ORDER BY p.id_peminjaman DESC", [$me['id']]);

$judul = 'Ajukan Peminjaman';
$aktif = 'peminjam/ajukan.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="card form-card">
<?php if (!$alat): ?>
    <p>Saat ini tidak ada alat yang tersedia.</p>
<?php else: ?>
<form method="post" class="form">
    <?= csrf_field() ?>
    <div class="grid-2">
        <label>Alat
            <select name="id_alat" required>
                <option value="">- pilih -</option>
                <?php foreach ($alat as $a): ?>
                    <option value="<?= (int)$a['id_alat'] ?>" <?= (string)$a['id_alat'] === $f['id_alat'] ? 'selected' : '' ?>><?= e($a['nama_alat']) ?> (stok <?= (int)$a['stok'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Jumlah <input type="number" name="jumlah" min="1" value="<?= e($f['jumlah']) ?>" required></label>
        <label>Tgl pinjam <input type="date" name="tgl_pinjam" min="<?= date('Y-m-d') ?>" value="<?= e($f['tgl_pinjam']) ?>" required></label>
        <label>Tgl rencana kembali <input type="date" name="tgl_rencana" min="<?= date('Y-m-d') ?>" value="<?= e($f['tgl_rencana']) ?>" required></label>
    </div>
    <p class="hint">Keterlambatan dikenakan denda <?= e(rupiah(TARIF_DENDA)) ?> per hari.</p>
    <div class="form-actions">
        <a class="btn red" href="<?= e(url('peminjam/dashboard.php')) ?>">Batal</a>
        <button class="btn green" type="submit">Ajukan</button>
    </div>
</form>
<?php endif; ?>
</div>

<h2 style="margin-bottom:10px">Riwayat pengajuan saya</h2>
<div class="table-wrap">
<table>
    <tr><th>No</th><th>Alat</th><th>Diajukan</th><th>Tgl pinjam</th><th>Rencana kembali</th><th>Status</th></tr>
    <?php foreach ($riwayat as $i => $p): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($p['barang']) ?></td>
        <td><?= tgl($p['tgl_pengajuan']) ?></td>
        <td><?= tgl($p['tgl_pinjam']) ?></td>
        <td><?= tgl($p['tgl_rencana_kembali']) ?></td>
        <td><?= badge_status($p['status']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$riwayat): ?><tr><td colspan="6" class="empty">Belum ada pengajuan.</td></tr><?php endif; ?>
</table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
