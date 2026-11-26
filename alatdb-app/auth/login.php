<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (current_user()) {
    redirect(home_for(current_user()['role']));
}

$error = '';
if (is_post()) {
    csrf_check();
    $username = post('username');
    $password = (string)($_POST['password'] ?? '');

    $u = one($db, 'SELECT * FROM users WHERE username = ?', [$username]);
    if ($u && password_verify($password, $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'       => (int)$u['id_user'],
            'nama'     => $u['nama'],
            'username' => $u['username'],
            'role'     => $u['role'],
        ];
        catat_log($db, (int)$u['id_user'], 'Login');
        redirect(home_for($u['role']));
    }
    $error = 'Username atau password salah.';
}

$judul = 'Login';
include __DIR__ . '/../includes/auth_header.php';
?>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Username
            <input type="text" name="username" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <button class="btn green block" type="submit">Login</button>
    </form>
    <p class="auth-link">Belum punya akun? <a href="<?= e(url('auth/signup.php')) ?>">Sign up</a></p>
<?php include __DIR__ . '/../includes/auth_footer.php'; ?>
