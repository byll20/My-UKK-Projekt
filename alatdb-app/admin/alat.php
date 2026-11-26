<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('admin');

if (is_post()) {
    csrf_check();
    $id = (int)post('id');
    $a = one($db, 'SELECT nama_alat, foto FROM alat WHERE id_alat = ?', [$id]);
    try {
        $db->prepare('DELETE FROM alat WHERE id_alat = ?')->execute([$id]);
        if ($a) {
            if ($a['foto'] && is_file(__DIR__ . '/../uploads/' . basename($a['foto']))) {
                @unlink(__DIR__ . '/../uploads/' . basename($a['foto']));
            }
            catat_log($db, $me['id'], 'Hapus alat ' . $a['nama_alat']);
        }
        flash('Alat berhasil dihapus.');
    } catch (PDOException $e) {
        flash('Alat tidak bisa dihapus karena sudah pernah dipinjam.', 'bad');
    }
    redirect('admin/alat.php');
}

$data = rows($db, 'SELECT a.*, k.nama_kategori FROM alat a JOIN kategori k ON k.id_kategori = a.id_kategori ORDER BY a.nama_alat');

$judul = 'Data Alat';
$aktif = 'admin/alat.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <span class="hint"><?= count($data) ?> alat</span>
    <div class="right">
        <a class="btn amber" href="<?= e(url('admin/kategori.php')) ?>">Kategori</a>
        <a class="btn green" href="<?= e(url('admin/alat_form.php')) ?>">+ Tambah</a>
    </div>
</div>
<div class="table-wrap">
<table>
    <tr><th>No</th><th>Foto</th><th>Nama alat</th><th>Kategori</th><th>Stok</th><th>Kondisi</th><th>Aksi</th></tr>
    <?php foreach ($data as $i => $a): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?php if ($a['foto']): ?><img class="thumb" src="<?= e(url('uploads/' . $a['foto'])) ?>" alt=""><?php else: ?>-<?php endif; ?></td>
        <td><?= e($a['nama_alat']) ?></td>
        <td><?= e($a['nama_kategori']) ?></td>
        <td><?= (int)$a['stok'] ?></td>
        <td><?= e(ucfirst($a['kondisi'])) ?></td>
        <td class="act">
            <a class="btn green sm" href="<?= e(url('admin/alat_form.php?id=' . $a['id_alat'])) ?>">Edit</a>
            <form method="post" class="inline" data-confirm="Apakah Anda yakin ingin menghapus alat ini?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['id_alat'] ?>">
                <button class="btn red sm" type="submit">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$data): ?><tr><td colspan="7" class="empty">Belum ada data alat.</td></tr><?php endif; ?>
</table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
