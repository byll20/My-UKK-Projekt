<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('peminjam');

$q   = trim((string)($_GET['q'] ?? ''));
$kat = (int)($_GET['kategori'] ?? 0);

$sql = 'SELECT a.*, k.nama_kategori FROM alat a JOIN kategori k ON k.id_kategori = a.id_kategori WHERE 1=1';
$par = [];
if ($q !== '') {
    $sql .= ' AND a.nama_alat LIKE ?';
    $par[] = '%' . $q . '%';
}
if ($kat) {
    $sql .= ' AND a.id_kategori = ?';
    $par[] = $kat;
}
$sql .= ' ORDER BY a.nama_alat';
$alat = rows($db, $sql, $par);
$kategori = rows($db, 'SELECT * FROM kategori ORDER BY nama_kategori');

$judul = 'Daftar Alat';
$aktif = 'peminjam/dashboard.php';
include __DIR__ . '/../includes/header.php';
?>
<form method="get" class="filter">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama alat...">
    <select name="kategori">
        <option value="0">Semua kategori</option>
        <?php foreach ($kategori as $k): ?>
            <option value="<?= (int)$k['id_kategori'] ?>" <?= $kat === (int)$k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn blue" type="submit">Cari</button>
</form>

<?php if (!$alat): ?>
    <div class="card empty">Alat tidak ditemukan.</div>
<?php else: ?>
<div class="alat-grid">
    <?php foreach ($alat as $a):
        $bisa = (int)$a['stok'] > 0 && $a['kondisi'] !== 'rusak berat'; ?>
    <div class="alat-card">
        <div class="foto">
            <?php if ($a['foto']): ?><img src="<?= e(url('uploads/' . $a['foto'])) ?>" alt="<?= e($a['nama_alat']) ?>"><?php else: ?>FOTO<?php endif; ?>
        </div>
        <h3><?= e($a['nama_alat']) ?></h3>
        <small><?= e($a['nama_kategori']) ?> &middot; <?= e(ucfirst($a['kondisi'])) ?></small>
        <span>Stok: <strong><?= (int)$a['stok'] ?></strong></span>
        <?php if ($bisa): ?>
            <a class="btn green" href="<?= e(url('peminjam/ajukan.php?id_alat=' . $a['id_alat'])) ?>">Pinjam</a>
        <?php else: ?>
            <span class="btn" style="opacity:.5;text-align:center">Tidak tersedia</span>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
