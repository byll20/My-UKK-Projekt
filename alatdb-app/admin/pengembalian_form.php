<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('admin');

$aktifPinjam = rows($db,
    "SELECT p.id_peminjaman, p.tgl_rencana_kembali, u.nama,
            GROUP_CONCAT(CONCAT(a.nama_alat, ' x', d.jumlah) SEPARATOR ', ') AS barang
     FROM peminjaman p
     JOIN users u ON u.id_user = p.id_peminjam
     LEFT JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
     LEFT JOIN alat a ON a.id_alat = d.id_alat
     WHERE p.status = 'dipinjam'
     GROUP BY p.id_peminjaman
     ORDER BY p.id_peminjaman");

$f = ['id_peminjaman' => (string)($_GET['id'] ?? ''), 'tgl_kembali' => date('Y-m-d'), 'kondisi' => 'baik'];
$error = '';
if (is_post()) {
    csrf_check();
    foreach ($f as $k => $_) {
        $f[$k] = post($k);
    }
    try {
        $hasil = proses_pengembalian($db, (int)$f['id_peminjaman'], $f['tgl_kembali'], $f['kondisi']);
        catat_log($db, $me['id'], 'Entri pengembalian peminjaman #' . (int)$f['id_peminjaman']);
        $info = $hasil['hari'] > 0
            ? 'Terlambat ' . $hasil['hari'] . ' hari, denda ' . rupiah($hasil['denda']) . '.'
            : 'Tepat waktu, tanpa denda.';
        flash('Pengembalian berhasil dicatat. ' . $info);
        redirect('admin/pengembalian.php');
    } catch (AppError $e) {
        $error = $e->getMessage();
    }
}

$judul = 'Tambah Pengembalian';
$aktif = 'admin/pengembalian.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="card form-card">
<?php if (!$aktifPinjam): ?>
    <p>Tidak ada peminjaman yang sedang berstatus dipinjam.</p>
<?php else: ?>
<form method="post" class="form">
    <?= csrf_field() ?>
    <label>Peminjaman
        <select name="id_peminjaman" required>
            <option value="">- pilih -</option>
            <?php foreach ($aktifPinjam as $p): ?>
                <option value="<?= (int)$p['id_peminjaman'] ?>" <?= (string)$p['id_peminjaman'] === $f['id_peminjaman'] ? 'selected' : '' ?>>
                    #<?= (int)$p['id_peminjaman'] ?> - <?= e($p['nama']) ?> - <?= e($p['barang']) ?> (rencana kembali <?= tgl($p['tgl_rencana_kembali']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <div class="grid-2">
        <label>Tgl kembali <input type="date" name="tgl_kembali" value="<?= e($f['tgl_kembali']) ?>" required></label>
        <label>Kondisi alat
            <select name="kondisi">
                <?php foreach (['baik', 'rusak ringan', 'rusak berat', 'hilang'] as $k): ?>
                    <option value="<?= $k ?>" <?= $f['kondisi'] === $k ? 'selected' : '' ?>><?= ucfirst($k) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <p class="hint">Hari terlambat dan denda dihitung otomatis (<?= e(rupiah(TARIF_DENDA)) ?> per hari). Stok bertambah kembali, kecuali alat hilang.</p>
    <div class="form-actions">
        <a class="btn red" href="<?= e(url('admin/pengembalian.php')) ?>">Batal</a>
        <button class="btn green" type="submit">Simpan</button>
    </div>
</form>
<?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
