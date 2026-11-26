<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$me = require_role('petugas');

$dari   = (string)($_GET['dari'] ?? date('Y-m-01'));
$sampai = (string)($_GET['sampai'] ?? date('Y-m-d'));
$jenis  = ($_GET['jenis'] ?? 'peminjaman') === 'pengembalian' ? 'pengembalian' : 'peminjaman';
$error  = '';
$data   = [];

if (!valid_date($dari) || !valid_date($sampai)) {
    $error = 'Format tanggal tidak valid.';
} elseif ($dari > $sampai) {
    $error = 'Tanggal awal tidak boleh setelah tanggal akhir.';
} elseif ($jenis === 'peminjaman') {
    $data = rows($db,
        "SELECT p.*, u.nama AS peminjam,
                GROUP_CONCAT(CONCAT(a.nama_alat, ' x', d.jumlah) SEPARATOR ', ') AS barang
         FROM peminjaman p
         JOIN users u ON u.id_user = p.id_peminjam
         LEFT JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
         LEFT JOIN alat a ON a.id_alat = d.id_alat
         WHERE p.tgl_pengajuan BETWEEN ? AND ?
         GROUP BY p.id_peminjaman
         ORDER BY p.tgl_pengajuan, p.id_peminjaman", [$dari, $sampai]);
} else {
    $data = rows($db,
        "SELECT g.*, p.tgl_rencana_kembali, u.nama AS peminjam,
                GROUP_CONCAT(CONCAT(a.nama_alat, ' x', d.jumlah) SEPARATOR ', ') AS barang
         FROM pengembalian g
         JOIN peminjaman p ON p.id_peminjaman = g.id_peminjaman
         JOIN users u ON u.id_user = p.id_peminjam
         LEFT JOIN detail_peminjaman d ON d.id_peminjaman = p.id_peminjaman
         LEFT JOIN alat a ON a.id_alat = d.id_alat
         WHERE g.tgl_kembali BETWEEN ? AND ?
         GROUP BY g.id_pengembalian
         ORDER BY g.tgl_kembali, g.id_pengembalian", [$dari, $sampai]);
}
$totalDenda = array_sum(array_map(fn($r) => (int)($r['denda'] ?? 0), $data));

$judul = 'Cetak Laporan';
$aktif = 'petugas/laporan.php';
include __DIR__ . '/../includes/header.php';
?>
<form method="get" class="card no-print">
    <div class="grid-2" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); align-items:end">
        <label>Dari tanggal <input type="date" name="dari" value="<?= e($dari) ?>"></label>
        <label>Sampai tanggal <input type="date" name="sampai" value="<?= e($sampai) ?>"></label>
        <label>Jenis laporan
            <select name="jenis">
                <option value="peminjaman" <?= $jenis === 'peminjaman' ? 'selected' : '' ?>>Peminjaman</option>
                <option value="pengembalian" <?= $jenis === 'pengembalian' ? 'selected' : '' ?>>Pengembalian</option>
            </select>
        </label>
        <button class="btn blue" type="submit">Tampilkan</button>
    </div>
</form>

<?php if (!$error): ?>
<div class="toolbar no-print">
    <span class="hint"><?= count($data) ?> data ditemukan</span>
    <button class="btn green" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
</div>

<div class="print-head">
    <h2>Laporan <?= $jenis === 'peminjaman' ? 'Peminjaman' : 'Pengembalian' ?> Alat - AlatDB</h2>
    <p>Periode <?= tgl($dari) ?> s/d <?= tgl($sampai) ?>. Dicetak oleh <?= e($me['nama']) ?> pada <?= date('d-m-Y H:i') ?>.</p>
</div>

<div class="table-wrap">
<table>
<?php if ($jenis === 'peminjaman'): ?>
    <tr><th>No</th><th>Tgl pengajuan</th><th>Peminjam</th><th>Alat</th><th>Tgl pinjam</th><th>Rencana kembali</th><th>Status</th></tr>
    <?php foreach ($data as $i => $p): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= tgl($p['tgl_pengajuan']) ?></td>
        <td><?= e($p['peminjam']) ?></td>
        <td><?= e($p['barang']) ?></td>
        <td><?= tgl($p['tgl_pinjam']) ?></td>
        <td><?= tgl($p['tgl_rencana_kembali']) ?></td>
        <td><?= e(ucfirst($p['status'])) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$data): ?><tr><td colspan="7" class="empty">Tidak ada data pada periode ini.</td></tr><?php endif; ?>
<?php else: ?>
    <tr><th>No</th><th>Tgl kembali</th><th>Peminjam</th><th>Alat</th><th>Rencana kembali</th><th>Terlambat</th><th>Denda</th><th>Kondisi</th></tr>
    <?php foreach ($data as $i => $g): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= tgl($g['tgl_kembali']) ?></td>
        <td><?= e($g['peminjam']) ?></td>
        <td><?= e($g['barang']) ?></td>
        <td><?= tgl($g['tgl_rencana_kembali']) ?></td>
        <td><?= (int)$g['hari_terlambat'] ?> hari</td>
        <td><?= e(rupiah((int)$g['denda'])) ?></td>
        <td><?= e(ucfirst($g['kondisi_kembali'])) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if ($data): ?>
    <tr><td colspan="6" style="text-align:right"><strong>Total denda</strong></td><td colspan="2"><strong><?= e(rupiah($totalDenda)) ?></strong></td></tr>
    <?php else: ?><tr><td colspan="8" class="empty">Tidak ada data pada periode ini.</td></tr><?php endif; ?>
<?php endif; ?>
</table>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
