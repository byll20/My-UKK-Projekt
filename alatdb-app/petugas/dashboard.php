<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('petugas');

$menunggu  = scalar($db, "SELECT COUNT(*) FROM peminjaman WHERE status = 'menunggu'");
$siap      = scalar($db, "SELECT COUNT(*) FROM peminjaman WHERE status = 'disetujui'");
$dipinjam  = scalar($db, "SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam'");
$terlambat = scalar($db, "SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam' AND tgl_rencana_kembali < CURDATE()");

$judul = 'Dashboard';
$aktif = 'petugas/dashboard.php';
include __DIR__ . '/../includes/header.php';
?>
<p>Halo, <strong><?= e($me['nama']) ?></strong>! Ringkasan hari ini:</p>
<div class="stats">
    <div class="stat warn"><small>Menunggu persetujuan</small><b><?= $menunggu ?></b></div>
    <div class="stat info"><small>Disetujui, belum diserahkan</small><b><?= $siap ?></b></div>
    <div class="stat info"><small>Sedang dipinjam</small><b><?= $dipinjam ?></b></div>
    <div class="stat bad"><small>Terlambat</small><b><?= $terlambat ?></b></div>
</div>
<div class="card">
    <h2>Tugas</h2>
    <div class="toolbar" style="justify-content:flex-start">
        <a class="btn blue" href="<?= e(url('petugas/persetujuan.php')) ?>">Proses persetujuan (<?= $menunggu ?>)</a>
        <a class="btn blue" href="<?= e(url('petugas/pemantauan.php')) ?>">Pantau pengembalian</a>
        <a class="btn blue" href="<?= e(url('petugas/laporan.php')) ?>">Cetak laporan</a>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
