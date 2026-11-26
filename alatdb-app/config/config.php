<?php
// Pengaturan database. Default ini cocok untuk XAMPP / Laragon.
// Bisa juga diganti lewat environment variable (DB_HOST, DB_NAME, DB_USER, DB_PASS).
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'alatdb');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

// Denda per hari keterlambatan (rupiah). Ubah sesuai kebutuhan.
define('TARIF_DENDA', 5000);
