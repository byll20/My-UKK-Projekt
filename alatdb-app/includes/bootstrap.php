<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// Alamat dasar aplikasi, otomatis (aman dipasang di subfolder htdocs).
$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
$appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
define('BASE_URL', ($docRoot !== '' && strpos($appRoot, $docRoot) === 0)
    ? rtrim(substr($appRoot, strlen($docRoot)), '/')
    : '');

try {
    $db = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Cek config/config.php dan pastikan database alatdb sudah di-import.');
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/pinjam.php';
