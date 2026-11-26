<?php
// Layout halaman login dan sign up. Variabel: $judul, $error (opsional).
$flash = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> - AlatDB</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="auth-body">
<div class="auth-box">
    <div class="auth-brand">AlatDB</div>
    <p class="auth-sub">Aplikasi Peminjaman Alat</p>
    <?php if ($flash): ?>
        <div class="alert <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert bad"><?= e($error) ?></div>
    <?php endif; ?>
