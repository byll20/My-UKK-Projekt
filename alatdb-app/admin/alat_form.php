<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('admin');

$kategori = rows($db, 'SELECT * FROM kategori ORDER BY nama_kategori');
$id = (int)($_GET['id'] ?? 0);
$f = ['nama_alat' => '', 'id_kategori' => '', 'stok' => '1', 'kondisi' => 'baik'];
$fotoLama = '';
if ($id) {
    $row = one($db, 'SELECT * FROM alat WHERE id_alat = ?', [$id]);
    if (!$row) {
        flash('Alat tidak ditemukan.', 'bad');
        redirect('admin/alat.php');
    }
    foreach ($f as $k => $_) {
        $f[$k] = (string)$row[$k];
    }
    $fotoLama = (string)$row['foto'];
}

$error = '';
if (is_post()) {
    csrf_check();
    foreach ($f as $k => $_) {
        $f[$k] = post($k);
    }
    $fotoBaru = null;

    if ($f['nama_alat'] === '') {
        $error = 'Nama alat wajib diisi.';
    } elseif (!one($db, 'SELECT id_kategori FROM kategori WHERE id_kategori = ?', [(int)$f['id_kategori']])) {
        $error = 'Pilih kategori terlebih dahulu.';
    } elseif (!ctype_digit($f['stok'])) {
        $error = 'Stok harus berupa angka 0 atau lebih.';
    } elseif (!in_array($f['kondisi'], ['baik', 'rusak ringan', 'rusak berat'], true)) {
        $error = 'Kondisi tidak valid.';
    } elseif (!empty($_FILES['foto']['name'])) {
        $up = $_FILES['foto'];
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = $up['error'] === UPLOAD_ERR_OK ? (new finfo(FILEINFO_MIME_TYPE))->file($up['tmp_name']) : '';
        if ($up['error'] !== UPLOAD_ERR_OK) {
            $error = 'Foto gagal diunggah (maksimal 2 MB).';
        } elseif ($up['size'] > 2 * 1024 * 1024) {
            $error = 'Ukuran foto maksimal 2 MB.';
        } elseif (!isset($ext[$mime])) {
            $error = 'Foto harus berformat JPG, PNG, atau WEBP.';
        } else {
            $fotoBaru = bin2hex(random_bytes(8)) . '.' . $ext[$mime];
            if (!move_uploaded_file($up['tmp_name'], __DIR__ . '/../uploads/' . $fotoBaru)) {
                $fotoBaru = null;
                $error = 'Foto gagal disimpan. Pastikan folder uploads bisa ditulis.';
            }
        }
    }

    if ($error === '') {
        $foto = $fotoBaru ?: ($fotoLama ?: null);
        if ($id) {
            $db->prepare('UPDATE alat SET nama_alat=?, id_kategori=?, stok=?, kondisi=?, foto=? WHERE id_alat=?')
               ->execute([$f['nama_alat'], (int)$f['id_kategori'], (int)$f['stok'], $f['kondisi'], $foto, $id]);
            if ($fotoBaru && $fotoLama && is_file(__DIR__ . '/../uploads/' . basename($fotoLama))) {
                @unlink(__DIR__ . '/../uploads/' . basename($fotoLama));
            }
            catat_log($db, $me['id'], 'Ubah alat ' . $f['nama_alat']);
        } else {
            $db->prepare('INSERT INTO alat (nama_alat, id_kategori, stok, kondisi, foto) VALUES (?,?,?,?,?)')
               ->execute([$f['nama_alat'], (int)$f['id_kategori'], (int)$f['stok'], $f['kondisi'], $foto]);
            catat_log($db, $me['id'], 'Tambah alat ' . $f['nama_alat']);
        }
        flash('Data alat berhasil disimpan.');
        redirect('admin/alat.php');
    }
}

$judul = $id ? 'Edit Alat' : 'Tambah Alat';
$aktif = 'admin/alat.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="card form-card">
<?php if (!$kategori): ?>
    <p>Belum ada kategori. <a href="<?= e(url('admin/kategori.php')) ?>">Tambah kategori dulu</a>.</p>
<?php else: ?>
<form method="post" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>
    <div class="grid-2">
        <label>Nama alat <input type="text" name="nama_alat" value="<?= e($f['nama_alat']) ?>" required></label>
        <label>Kategori
            <select name="id_kategori" required>
                <option value="">- pilih -</option>
                <?php foreach ($kategori as $k): ?>
                    <option value="<?= (int)$k['id_kategori'] ?>" <?= (string)$k['id_kategori'] === $f['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Jumlah stok <input type="number" name="stok" min="0" value="<?= e($f['stok']) ?>" required></label>
        <label>Kondisi
            <select name="kondisi">
                <?php foreach (['baik', 'rusak ringan', 'rusak berat'] as $k): ?>
                    <option value="<?= $k ?>" <?= $f['kondisi'] === $k ? 'selected' : '' ?>><?= ucfirst($k) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <label>Foto (JPG, PNG, WEBP, maks. 2 MB)
        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp">
        <?php if ($fotoLama): ?><span class="hint">Foto saat ini: <img class="thumb" src="<?= e(url('uploads/' . $fotoLama)) ?>" alt=""> (pilih file baru untuk mengganti)</span><?php endif; ?>
    </label>
    <div class="form-actions">
        <a class="btn red" href="<?= e(url('admin/alat.php')) ?>">Batal</a>
        <button class="btn green" type="submit">Simpan</button>
    </div>
</form>
<?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
