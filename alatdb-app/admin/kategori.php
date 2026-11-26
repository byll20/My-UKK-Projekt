<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('admin');

if (is_post()) {
    csrf_check();
    $aksi = post('aksi');
    $id   = (int)post('id');
    $nama = post('nama_kategori');
    try {
        if ($aksi === 'hapus') {
            $db->prepare('DELETE FROM kategori WHERE id_kategori = ?')->execute([$id]);
            catat_log($db, $me['id'], 'Hapus kategori #' . $id);
            flash('Kategori berhasil dihapus.');
        } elseif ($nama === '') {
            flash('Nama kategori wajib diisi.', 'bad');
        } elseif ($id) {
            $db->prepare('UPDATE kategori SET nama_kategori = ? WHERE id_kategori = ?')->execute([$nama, $id]);
            catat_log($db, $me['id'], 'Ubah kategori ' . $nama);
            flash('Kategori berhasil diubah.');
        } else {
            $db->prepare('INSERT INTO kategori (nama_kategori) VALUES (?)')->execute([$nama]);
            catat_log($db, $me['id'], 'Tambah kategori ' . $nama);
            flash('Kategori berhasil ditambah.');
        }
    } catch (PDOException $e) {
        flash('Kategori tidak bisa dihapus karena masih dipakai oleh alat.', 'bad');
    }
    redirect('admin/kategori.php');
}

$edit = null;
if (!empty($_GET['edit'])) {
    $edit = one($db, 'SELECT * FROM kategori WHERE id_kategori = ?', [(int)$_GET['edit']]);
}
$data = rows($db, 'SELECT k.*, (SELECT COUNT(*) FROM alat a WHERE a.id_kategori = k.id_kategori) AS jml FROM kategori k ORDER BY nama_kategori');

$judul = 'Kategori Alat';
$aktif = 'admin/alat.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="toolbar"><a class="btn" href="<?= e(url('admin/alat.php')) ?>">&larr; Kembali ke data alat</a></div>
<div class="card form-card">
    <h2><?= $edit ? 'Ubah kategori' : 'Tambah kategori' ?></h2>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $edit ? (int)$edit['id_kategori'] : 0 ?>">
        <label>Nama kategori <input type="text" name="nama_kategori" value="<?= e($edit['nama_kategori'] ?? '') ?>" required></label>
        <div class="form-actions">
            <?php if ($edit): ?><a class="btn red" href="<?= e(url('admin/kategori.php')) ?>">Batal</a><?php endif; ?>
            <button class="btn green" type="submit">Simpan</button>
        </div>
    </form>
</div>
<div class="table-wrap">
<table>
    <tr><th>No</th><th>Nama kategori</th><th>Jumlah alat</th><th>Aksi</th></tr>
    <?php foreach ($data as $i => $k): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($k['nama_kategori']) ?></td>
        <td><?= (int)$k['jml'] ?></td>
        <td class="act">
            <a class="btn green sm" href="<?= e(url('admin/kategori.php?edit=' . $k['id_kategori'])) ?>">Edit</a>
            <form method="post" class="inline" data-confirm="Apakah Anda yakin ingin menghapus kategori ini?">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$k['id_kategori'] ?>">
                <button class="btn red sm" type="submit">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$data): ?><tr><td colspan="4" class="empty">Belum ada kategori.</td></tr><?php endif; ?>
</table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
