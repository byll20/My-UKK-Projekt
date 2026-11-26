<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('admin');

$peminjam = rows($db, "SELECT id_user, nama, username FROM users WHERE role = 'peminjam' ORDER BY nama");
$alat     = rows($db, "SELECT id_alat, nama_alat, stok FROM alat WHERE stok > 0 AND kondisi <> 'rusak berat' ORDER BY nama_alat");

$f = [
    'id_peminjam' => '', 'id_alat' => '', 'jumlah' => '1',
    'tgl_pinjam' => date('Y-m-d'), 'tgl_rencana' => date('Y-m-d', strtotime('+3 days')),
    'status' => 'dipinjam',
];
$error = '';
if (is_post()) {
    csrf_check();
    foreach ($f as $k => $_) {
        $f[$k] = post($k);
    }
    try {
        buat_peminjaman(
            $db, (int)$f['id_peminjam'], (int)$f['id_alat'], (int)$f['jumlah'],
            $f['tgl_pinjam'], $f['tgl_rencana'], $f['status'],
            $f['status'] === 'menunggu' ? null : $me['id']
        );
        catat_log($db, $me['id'], 'Entri peminjaman untuk user #' . (int)$f['id_peminjam']);
        flash('Data peminjaman berhasil disimpan.');
        redirect('admin/peminjaman.php');
    } catch (AppError $e) {
        $error = $e->getMessage();
    }
}

$judul = 'Tambah Peminjaman';
$aktif = 'admin/peminjaman.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="card form-card">
<?php if (!$peminjam || !$alat): ?>
    <p>Belum ada peminjam atau alat yang tersedia, jadi peminjaman belum bisa dibuat.</p>
<?php else: ?>
<form method="post" class="form">
    <?= csrf_field() ?>
    <div class="grid-2">
        <label>Peminjam
            <select name="id_peminjam" required>
                <option value="">- pilih -</option>
                <?php foreach ($peminjam as $u): ?>
                    <option value="<?= (int)$u['id_user'] ?>" <?= (string)$u['id_user'] === $f['id_peminjam'] ? 'selected' : '' ?>><?= e($u['nama']) ?> (<?= e($u['username']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Alat
            <select name="id_alat" required>
                <option value="">- pilih -</option>
                <?php foreach ($alat as $a): ?>
                    <option value="<?= (int)$a['id_alat'] ?>" <?= (string)$a['id_alat'] === $f['id_alat'] ? 'selected' : '' ?>><?= e($a['nama_alat']) ?> (stok <?= (int)$a['stok'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Jumlah <input type="number" name="jumlah" min="1" value="<?= e($f['jumlah']) ?>" required></label>
        <label>Status
            <select name="status">
                <option value="dipinjam" <?= $f['status'] === 'dipinjam' ? 'selected' : '' ?>>Dipinjam (langsung dipakai)</option>
                <option value="disetujui" <?= $f['status'] === 'disetujui' ? 'selected' : '' ?>>Disetujui (belum diserahkan)</option>
                <option value="menunggu" <?= $f['status'] === 'menunggu' ? 'selected' : '' ?>>Menunggu persetujuan</option>
            </select>
        </label>
        <label>Tgl pinjam <input type="date" name="tgl_pinjam" value="<?= e($f['tgl_pinjam']) ?>" required></label>
        <label>Tgl rencana kembali <input type="date" name="tgl_rencana" value="<?= e($f['tgl_rencana']) ?>" required></label>
    </div>
    <p class="hint">Stok berkurang otomatis untuk status Dipinjam dan Disetujui.</p>
    <div class="form-actions">
        <a class="btn red" href="<?= e(url('admin/peminjaman.php')) ?>">Batal</a>
        <button class="btn green" type="submit">Simpan</button>
    </div>
</form>
<?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
