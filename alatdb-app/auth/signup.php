<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (current_user()) {
    redirect(home_for(current_user()['role']));
}

$error = '';
$f = ['nama' => '', 'username' => '', 'nik' => '', 'no_hp' => '', 'alamat' => ''];

if (is_post()) {
    csrf_check();
    foreach ($f as $k => $_) {
        $f[$k] = post($k);
    }
    $password = (string)($_POST['password'] ?? '');

    if ($f['nama'] === '' || $f['username'] === '' || $password === '') {
        $error = 'Nama, username, dan password wajib diisi.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $f['username'])) {
        $error = 'Username 3-30 karakter: huruf, angka, atau garis bawah.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($f['nik'] !== '' && !preg_match('/^[0-9]{8,20}$/', $f['nik'])) {
        $error = 'NIK hanya angka (8-20 digit).';
    } elseif (one($db, 'SELECT id_user FROM users WHERE username = ?', [$f['username']])) {
        $error = 'Username sudah dipakai.';
    } else {
        // Akun yang daftar sendiri selalu berperan sebagai peminjam.
        $db->prepare(
            "INSERT INTO users (nama, username, password, role, nik, alamat, no_hp) VALUES (?, ?, ?, 'peminjam', ?, ?, ?)"
        )->execute([
            $f['nama'], $f['username'], password_hash($password, PASSWORD_DEFAULT),
            $f['nik'] ?: null, $f['alamat'] ?: null, $f['no_hp'] ?: null,
        ]);
        catat_log($db, (int)$db->lastInsertId(), 'Sign up');
        flash('Akun berhasil dibuat. Silakan login.');
        redirect('auth/login.php');
    }
}

$judul = 'Sign Up';
include __DIR__ . '/../includes/auth_header.php';
?>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Nama lengkap <input type="text" name="nama" value="<?= e($f['nama']) ?>" required></label>
        <label>Username <input type="text" name="username" value="<?= e($f['username']) ?>" required></label>
        <label>Password <input type="password" name="password" required></label>
        <label>NIK <input type="text" name="nik" value="<?= e($f['nik']) ?>" inputmode="numeric"></label>
        <label>No. telp <input type="text" name="no_hp" value="<?= e($f['no_hp']) ?>"></label>
        <label>Alamat <textarea name="alamat" rows="2"><?= e($f['alamat']) ?></textarea></label>
        <button class="btn green block" type="submit">Daftar</button>
    </form>
    <p class="auth-link">Sudah punya akun? <a href="<?= e(url('auth/login.php')) ?>">Login</a></p>
<?php include __DIR__ . '/../includes/auth_footer.php'; ?>
