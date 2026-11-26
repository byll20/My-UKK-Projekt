<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('petugas');

$today = date('Y-m-d');
$aktifPinjam = rows($db,
    "SELECT p.*, u.nama AS peminjam, u.no_hp,
            GROUP_CONCAT(CONCAT(a.nama_alat, ' x', d.jumlah) SEPARATOR ', ') AS barang
     FROM peminjaman p
     JOIN users u ON u.id_user = p.id_peminjam
     LEFT JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
     LEFT JOIN alat a ON a.id_alat = d.id_alat
     WHERE p.status = 'dipinjam'
     GROUP BY p.id_peminjaman
     ORDER BY p.tgl_rencana_kembali");

$riwayat = rows($db,
    "SELECT g.*, u.nama AS peminjam,
            GROUP_CONCAT(CONCAT(a.nama_alat, ' x', d.jumlah) SEPARATOR ', ') AS barang
     FROM pengembalian g
     JOIN peminjaman p ON p.id_peminjaman = g.id_peminjaman
     JOIN users u ON u.id_user = p.id_peminjam
     LEFT JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
     LEFT JOIN alat a ON a.id_alat = d.id_alat
     GROUP BY g.id_pengembalian
     ORDER BY g.id_pengembalian DESC LIMIT 20");

$judul = 'Pemantauan Pengembalian';
$aktif = 'petugas/pemantauan.php';
include __DIR__ . '/../includes/header.php';
?>
<h2 style="margin-bottom:10px">Alat yang sedang dipinjam</h2>
<div class="table-wrap" style="margin-bottom:24px">
<table>
    <tr><th>No</th><th>Peminjam</th><th>No. HP</th><th>Alat</th><th>Rencana kembali</th><th>Status</th><th>Perkiraan denda</th></tr>
    <?php foreach ($aktifPinjam as $i => $p):
        $hari = hari_terlambat($p['tgl_rencana_kembali'], $today); ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($p['peminjam']) ?></td>
        <td><?= e($p['no_hp'] ?: '-') ?></td>
        <td><?= e($p['barang']) ?></td>
        <td><?= tgl($p['tgl_rencana_kembali']) ?></td>
        <td><?= $hari > 0 ? '<span class="badge bad">Terlambat ' . $hari . ' hari</span>' : '<span class="badge ok">Aman</span>' ?></td>
        <td><?= $hari > 0 ? e(rupiah(hitung_denda($hari))) : '-' ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$aktifPinjam): ?><tr><td colspan="7" class="empty">Tidak ada alat yang sedang dipinjam.</td></tr><?php endif; ?>
</table>
</div>

<h2 style="margin-bottom:10px">20 pengembalian terakhir</h2>
<div class="table-wrap">
<table>
    <tr><th>No</th><th>Peminjam</th><th>Alat</th><th>Tgl kembali</th><th>Terlambat</th><th>Denda</th><th>Kondisi</th></tr>
    <?php foreach ($riwayat as $i => $g): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($g['peminjam']) ?></td>
        <td><?= e($g['barang']) ?></td>
        <td><?= tgl($g['tgl_kembali']) ?></td>
        <td><?= (int)$g['hari_terlambat'] ?> hari</td>
        <td><?= e(rupiah((int)$g['denda'])) ?></td>
        <td><?= e(ucfirst($g['kondisi_kembali'])) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$riwayat): ?><tr><td colspan="7" class="empty">Belum ada pengembalian.</td></tr><?php endif; ?>
</table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
