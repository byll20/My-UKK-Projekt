<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('admin');

$id = (int)($_GET['id'] ?? 0);
$f = ['nama' => '', 'username' => '', 'role' => 'peminjam', 'nik' => '', 'no_hp' => '', 'alamat' => ''];
if ($id) {
    $row = one($db, 'SELECT * FROM users WHERE id_user = ?', [$id]);
    if (!$row) {
        flash('User tidak ditemukan.', 'bad');
        redirect('admin/user.php');
    }
    foreach ($f as $k => $_) {
        $f[$k] = (string)($row[$k] ?? '');
    }
}

$error = '';
if (is_post()) {
    csrf_check();
    foreach ($f as $k => $_) {
        $f[$k] = post($k);
    }
    $password = (string)($_POST['password'] ?? '');

    if ($f['nama'] === '' || $f['username'] === '') {
        $error = 'Nama dan username wajib diisi.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $f['username'])) {
        $error = 'Username 3-30 karakter: huruf, angka, atau garis bawah.';
    } elseif (!in_array($f['role'], ['admin', 'petugas', 'peminjam'], true)) {
        $error = 'Role tidak valid.';
    } elseif (!$id && strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== '' && strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($f['nik'] !== '' && !preg_match('/^[0-9]{8,20}$/', $f['nik'])) {
        $error = 'NIK hanya angka (8-20 digit).';
    } elseif ($id === $me['id'] && $f['role'] !== 'admin') {
        $error = 'Role akun yang sedang dipakai tidak boleh diubah dari admin.';
    } elseif (one($db, 'SELECT id_user FROM users WHERE username = ? AND id_user <> ?', [$f['username'], $id])) {
        $error = 'Username sudah dipakai.';
    } else {
        if ($id) {
            $db->prepare('UPDATE users SET nama=?, username=?, role=?, nik=?, alamat=?, no_hp=? WHERE id_user=?')
               ->execute([$f['nama'], $f['username'], $f['role'], $f['nik'] ?: null, $f['alamat'] ?: null, $f['no_hp'] ?: null, $id]);
            if ($password !== '') {
                $db->prepare('UPDATE users SET password=? WHERE id_user=?')
                   ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            }
            catat_log($db, $me['id'], 'Ubah user ' . $f['username']);
        } else {
            $db->prepare('INSERT INTO users (nama, username, password, role, nik, alamat, no_hp) VALUES (?,?,?,?,?,?,?)')
               ->execute([$f['nama'], $f['username'], password_hash($password, PASSWORD_DEFAULT), $f['role'], $f['nik'] ?: null, $f['alamat'] ?: null, $f['no_hp'] ?: null]);
            catat_log($db, $me['id'], 'Tambah user ' . $f['username']);
        }
        flash('Data user berhasil disimpan.');
        redirect('admin/user.php');
    }
}

$judul = $id ? 'Edit User' : 'Tambah User';
$aktif = 'admin/user.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="card form-card">
<form method="post" class="form">
    <?= csrf_field() ?>
    <div class="grid-2">
        <label>Nama <input type="text" name="nama" value="<?= e($f['nama']) ?>" required></label>
        <label>Username <input type="text" name="username" value="<?= e($f['username']) ?>" required></label>
        <label>Password <input type="password" name="password" <?= $id ? '' : 'required' ?>>
            <?php if ($id): ?><span class="hint">Kosongkan jika tidak ingin mengubah.</span><?php endif; ?>
        </label>
        <label>Role
            <select name="role">
                <?php foreach (['admin', 'petugas', 'peminjam'] as $r): ?>
                    <option value="<?= $r ?>" <?= $f['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>NIK <input type="text" name="nik" value="<?= e($f['nik']) ?>" inputmode="numeric"></label>
        <label>No. HP <input type="text" name="no_hp" value="<?= e($f['no_hp']) ?>"></label>
    </div>
    <label>Alamat <textarea name="alamat" rows="2"><?= e($f['alamat']) ?></textarea></label>
    <div class="form-actions">
        <a class="btn red" href="<?= e(url('admin/user.php')) ?>">Batal</a>
        <button class="btn green" type="submit">Simpan</button>
    </div>
</form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
