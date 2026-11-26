<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('admin');

if (is_post()) {
    csrf_check();
    $id = (int)post('id');
    if ($id === $me['id']) {
        flash('Akun yang sedang dipakai tidak bisa dihapus.', 'bad');
    } else {
        try {
            $u = one($db, 'SELECT username FROM users WHERE id_user = ?', [$id]);
            $db->prepare('DELETE FROM users WHERE id_user = ?')->execute([$id]);
            if ($u) {
                catat_log($db, $me['id'], 'Hapus user ' . $u['username']);
            }
            flash('User berhasil dihapus.');
        } catch (PDOException $e) {
            flash('User tidak bisa dihapus karena masih punya data peminjaman.', 'bad');
        }
    }
    redirect('admin/user.php');
}

$data = rows($db, "SELECT * FROM users ORDER BY FIELD(role,'admin','petugas','peminjam'), nama");

$judul = 'Data User';
$aktif = 'admin/user.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
    <span class="hint"><?= count($data) ?> user</span>
    <a class="btn green" href="<?= e(url('admin/user_form.php')) ?>">+ Tambah</a>
</div>
<div class="table-wrap">
<table>
    <tr><th>No</th><th>Nama</th><th>Username</th><th>Role</th><th>NIK</th><th>No. HP</th><th>Aksi</th></tr>
    <?php foreach ($data as $i => $u): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($u['nama']) ?></td>
        <td><?= e($u['username']) ?></td>
        <td><?= e(ucfirst($u['role'])) ?></td>
        <td><?= e($u['nik'] ?: '-') ?></td>
        <td><?= e($u['no_hp'] ?: '-') ?></td>
        <td class="act">
            <a class="btn green sm" href="<?= e(url('admin/user_form.php?id=' . $u['id_user'])) ?>">Edit</a>
            <form method="post" class="inline" data-confirm="Apakah Anda yakin ingin menghapus user ini?">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id_user'] ?>">
                <button class="btn red sm" type="submit">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
