<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('admin');

$total_alat   = scalar($db, 'SELECT COUNT(*) FROM alat');
$total_user   = scalar($db, 'SELECT COUNT(*) FROM users');
$menunggu     = scalar($db, "SELECT COUNT(*) FROM peminjaman WHERE status = 'menunggu'");
$dipinjam     = scalar($db, "SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam'");
$terlambat    = scalar($db, "SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam' AND tgl_rencana_kembali < CURDATE()");

$judul = 'Dashboard';
$aktif = 'admin/dashboard.php';
include __DIR__ . '/../includes/header.php';
?>
<p>Halo, <strong><?= e($me['nama']) ?></strong>! Selamat datang di AlatDB.</p>
<div class="stats">
    <div class="stat good"><small>Total alat (jenis)</small><b><?= $total_alat ?></b></div>
    <div class="stat info"><small>Total user</small><b><?= $total_user ?></b></div>
    <div class="stat warn"><small>Menunggu persetujuan</small><b><?= $menunggu ?></b></div>
    <div class="stat info"><small>Sedang dipinjam</small><b><?= $dipinjam ?></b></div>
    <div class="stat bad"><small>Terlambat</small><b><?= $terlambat ?></b></div>
</div>
<div class="card">
    <h2>Menu cepat</h2>
    <div class="right toolbar" style="justify-content:flex-start">
        <a class="btn blue" href="<?= e(url('admin/user_form.php')) ?>">+ User</a>
        <a class="btn blue" href="<?= e(url('admin/alat_form.php')) ?>">+ Alat</a>
        <a class="btn blue" href="<?= e(url('admin/peminjaman_form.php')) ?>">+ Peminjaman</a>
        <a class="btn blue" href="<?= e(url('admin/pengembalian_form.php')) ?>">+ Pengembalian</a>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
