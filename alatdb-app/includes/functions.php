<?php
// Fungsi bantu umum.

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function post(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

// Pesan sementara (flash). flash('teks') untuk menyimpan, flash() untuk mengambil.
function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $tokenSesi  = (string)($_SESSION['csrf'] ?? '');
    $tokenKirim = (string)($_POST['csrf'] ?? '');
    // Token sesi yang kosong tidak boleh dianggap cocok dengan token kosong.
    if ($tokenSesi === '' || !hash_equals($tokenSesi, $tokenKirim)) {
        http_response_code(419);
        exit('Sesi tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

// ---------- Login dan role ----------
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function home_for(string $role): string
{
    return [
        'admin'    => 'admin/dashboard.php',
        'petugas'  => 'petugas/dashboard.php',
        'peminjam' => 'peminjam/dashboard.php',
    ][$role] ?? 'auth/login.php';
}

// Hanya role yang disebutkan yang boleh membuka halaman.
function require_role(string ...$roles): array
{
    $u = current_user();
    if (!$u) {
        redirect('auth/login.php');
    }
    if (!in_array($u['role'], $roles, true)) {
        redirect(home_for($u['role']));
    }
    return $u;
}

function menu_for(string $role): array
{
    switch ($role) {
        case 'admin':
            return [
                ['Dashboard', 'admin/dashboard.php'],
                ['User', 'admin/user.php'],
                ['Alat', 'admin/alat.php'],
                ['Peminjaman', 'admin/peminjaman.php'],
                ['Pengembalian', 'admin/pengembalian.php'],
                ['Log Aktivitas', 'admin/log.php'],
            ];
        case 'petugas':
            return [
                ['Dashboard', 'petugas/dashboard.php'],
                ['Persetujuan', 'petugas/persetujuan.php'],
                ['Pemantauan', 'petugas/pemantauan.php'],
                ['Laporan', 'petugas/laporan.php'],
            ];
        default:
            return [
                ['Daftar Alat', 'peminjam/dashboard.php'],
                ['Pengajuan', 'peminjam/ajukan.php'],
                ['Pengembalian', 'peminjam/pengembalian.php'],
            ];
    }
}

// ---------- Database ----------
function rows(PDO $db, string $sql, array $params = []): array
{
    $st = $db->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function one(PDO $db, string $sql, array $params = []): ?array
{
    $st = $db->prepare($sql);
    $st->execute($params);
    $r = $st->fetch();
    return $r === false ? null : $r;
}

function scalar(PDO $db, string $sql, array $params = []): int
{
    $st = $db->prepare($sql);
    $st->execute($params);
    return (int)$st->fetchColumn();
}

function catat_log(PDO $db, ?int $idUser, string $aktivitas): void
{
    if ($idUser === null) {
        return;
    }
    $st = $db->prepare('INSERT INTO log_aktivitas (id_user, aktivitas) VALUES (?, ?)');
    $st->execute([$idUser, mb_substr($aktivitas, 0, 255)]);
}

// ---------- Tampilan ----------
function rupiah(int $n): string
{
    return 'Rp' . number_format($n, 0, ',', '.');
}

function tgl(?string $d): string
{
    return $d ? date('d-m-Y', strtotime($d)) : '-';
}

function badge_status(string $s): string
{
    $kelas = [
        'menunggu'     => 'warn',
        'disetujui'    => 'info',
        'dipinjam'     => 'info',
        'ditolak'      => 'bad',
        'dikembalikan' => 'ok',
    ][$s] ?? 'info';
    return '<span class="badge ' . $kelas . '">' . e(ucfirst($s)) . '</span>';
}

function valid_date(string $d): bool
{
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x !== false && $x->format('Y-m-d') === $d;
}
