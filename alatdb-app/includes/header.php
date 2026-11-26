<?php
// Layout halaman setelah login. Variabel yang dipakai: $judul, $aktif, $error (opsional).
$me     = current_user();
$flash  = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> - AlatDB</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="brand">AlatDB</div>
        <nav>
            <?php foreach (menu_for($me['role']) as [$label, $path]): ?>
                <a href="<?= e(url($path)) ?>" class="<?= ($aktif ?? '') === $path ? 'on' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="who">
            <strong><?= e($me['nama']) ?></strong>
            <span><?= e(ucfirst($me['role'])) ?></span>
            <a href="<?= e(url('auth/logout.php')) ?>">Keluar</a>
        </div>
    </aside>
    <main class="content">
        <h1 class="page-title"><?= e($judul) ?></h1>
        <?php if ($flash): ?>
            <div class="alert <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert bad"><?= e($error) ?></div>
        <?php endif; ?>
