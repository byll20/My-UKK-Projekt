<?php
// Logika peminjaman dan pengembalian. Semua yang mengubah stok dibungkus transaksi
// (beginTransaction, commit, rollBack) supaya data tetap konsisten.

class AppError extends RuntimeException
{
}

function hari_terlambat(string $rencana, string $kembali): int
{
    $d = (new DateTime($rencana))->diff(new DateTime($kembali));
    return ($d->invert === 0 && $d->days > 0) ? (int)$d->days : 0;
}

function hitung_denda(int $hari): int
{
    return $hari * TARIF_DENDA;
}

// Membuat peminjaman baru dengan satu jenis alat.
// status 'menunggu' tidak mengurangi stok. 'disetujui' dan 'dipinjam' langsung mengurangi stok.
function buat_peminjaman(
    PDO $db,
    int $idPeminjam,
    int $idAlat,
    int $jumlah,
    string $tglPinjam,
    string $tglRencana,
    string $status = 'menunggu',
    ?int $idPetugas = null
): int {
    if (!in_array($status, ['menunggu', 'disetujui', 'dipinjam'], true)) {
        throw new AppError('Status tidak valid.');
    }
    if ($jumlah < 1) {
        throw new AppError('Jumlah minimal 1.');
    }
    if (!valid_date($tglPinjam) || !valid_date($tglRencana)) {
        throw new AppError('Tanggal tidak valid.');
    }
    if ($tglRencana < $tglPinjam) {
        throw new AppError('Tanggal rencana kembali tidak boleh sebelum tanggal pinjam.');
    }

    $db->beginTransaction();
    try {
        $alat = one($db, 'SELECT nama_alat, stok, kondisi FROM alat WHERE id_alat = ? FOR UPDATE', [$idAlat]);
        if (!$alat) {
            throw new AppError('Alat tidak ditemukan.');
        }
        if ($alat['kondisi'] === 'rusak berat') {
            throw new AppError($alat['nama_alat'] . ' sedang rusak berat dan tidak bisa dipinjam.');
        }
        if ((int)$alat['stok'] < $jumlah) {
            throw new AppError('Stok ' . $alat['nama_alat'] . ' tidak cukup (tersisa ' . $alat['stok'] . ').');
        }
        if (!one($db, 'SELECT id_user FROM users WHERE id_user = ? AND role = ?', [$idPeminjam, 'peminjam'])) {
            throw new AppError('Peminjam tidak ditemukan.');
        }

        $st = $db->prepare(
            'INSERT INTO peminjaman (id_peminjam, id_petugas, tgl_pengajuan, tgl_pinjam, tgl_rencana_kembali, status)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $st->execute([$idPeminjam, $idPetugas, date('Y-m-d'), $tglPinjam, $tglRencana, $status]);
        $id = (int)$db->lastInsertId();

        $db->prepare('INSERT INTO detail_peminjaman (id_peminjaman, id_alat, jumlah) VALUES (?, ?, ?)')
           ->execute([$id, $idAlat, $jumlah]);

        if ($status !== 'menunggu') {
            $db->prepare('UPDATE alat SET stok = stok - ? WHERE id_alat = ?')->execute([$jumlah, $idAlat]);
        }
        $db->commit();
        return $id;
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

// Petugas menyetujui: stok berkurang, status jadi 'disetujui'.
function setujui_peminjaman(PDO $db, int $id, int $idPetugas): void
{
    $db->beginTransaction();
    try {
        $p = one($db, 'SELECT status FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE', [$id]);
        if (!$p || $p['status'] !== 'menunggu') {
            throw new AppError('Pengajuan ini sudah diproses.');
        }
        $items = rows(
            $db,
            'SELECT d.id_alat, d.jumlah, a.stok, a.nama_alat
             FROM detail_peminjaman d JOIN alat a ON a.id_alat = d.id_alat
             WHERE d.id_peminjaman = ? FOR UPDATE',
            [$id]
        );
        foreach ($items as $it) {
            if ((int)$it['stok'] < (int)$it['jumlah']) {
                throw new AppError('Stok ' . $it['nama_alat'] . ' tidak cukup untuk disetujui (tersisa ' . $it['stok'] . ').');
            }
        }
        foreach ($items as $it) {
            $db->prepare('UPDATE alat SET stok = stok - ? WHERE id_alat = ?')->execute([$it['jumlah'], $it['id_alat']]);
        }
        $db->prepare("UPDATE peminjaman SET status = 'disetujui', id_petugas = ? WHERE id_peminjaman = ?")
           ->execute([$idPetugas, $id]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

function tolak_peminjaman(PDO $db, int $id, int $idPetugas): void
{
    $st = $db->prepare("UPDATE peminjaman SET status = 'ditolak', id_petugas = ? WHERE id_peminjaman = ? AND status = 'menunggu'");
    $st->execute([$idPetugas, $id]);
    if ($st->rowCount() === 0) {
        throw new AppError('Pengajuan ini sudah diproses.');
    }
}

// Alat diserahkan ke peminjam: status 'disetujui' menjadi 'dipinjam'.
function serahkan_alat(PDO $db, int $id): void
{
    $st = $db->prepare("UPDATE peminjaman SET status = 'dipinjam', tgl_pinjam = CURDATE() WHERE id_peminjaman = ? AND status = 'disetujui'");
    $st->execute([$id]);
    if ($st->rowCount() === 0) {
        throw new AppError('Peminjaman ini tidak berstatus disetujui.');
    }
}

// Mencatat pengembalian: hitung terlambat dan denda, stok kembali (kecuali alat hilang).
function proses_pengembalian(PDO $db, int $id, string $tglKembali, string $kondisi): array
{
    if (!in_array($kondisi, ['baik', 'rusak ringan', 'rusak berat', 'hilang'], true)) {
        throw new AppError('Kondisi alat tidak valid.');
    }
    if (!valid_date($tglKembali)) {
        throw new AppError('Tanggal kembali tidak valid.');
    }

    $db->beginTransaction();
    try {
        $p = one($db, 'SELECT status, tgl_rencana_kembali, tgl_pinjam FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE', [$id]);
        if (!$p || $p['status'] !== 'dipinjam') {
            throw new AppError('Peminjaman ini tidak sedang dipinjam.');
        }
        if ($p['tgl_pinjam'] && $tglKembali < $p['tgl_pinjam']) {
            throw new AppError('Tanggal kembali tidak boleh sebelum tanggal pinjam.');
        }
        $hari  = hari_terlambat($p['tgl_rencana_kembali'], $tglKembali);
        $denda = hitung_denda($hari);

        $db->prepare(
            'INSERT INTO pengembalian (id_peminjaman, tgl_kembali, hari_terlambat, denda, kondisi_kembali)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$id, $tglKembali, $hari, $denda, $kondisi]);

        $db->prepare("UPDATE peminjaman SET status = 'dikembalikan' WHERE id_peminjaman = ?")->execute([$id]);

        if ($kondisi !== 'hilang') {
            $db->prepare(
                'UPDATE alat a JOIN detail_peminjaman d ON d.id_alat = a.id_alat
                 SET a.stok = a.stok + d.jumlah WHERE d.id_peminjaman = ?'
            )->execute([$id]);
        }
        $db->commit();
        return ['hari' => $hari, 'denda' => $denda];
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

// Menghapus peminjaman. Kalau stoknya sedang terpakai, stok dikembalikan dulu.
function hapus_peminjaman(PDO $db, int $id): void
{
    $db->beginTransaction();
    try {
        $p = one($db, 'SELECT status FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE', [$id]);
        if (!$p) {
            throw new AppError('Data tidak ditemukan.');
        }
        if (in_array($p['status'], ['disetujui', 'dipinjam'], true)) {
            $db->prepare(
                'UPDATE alat a JOIN detail_peminjaman d ON d.id_alat = a.id_alat
                 SET a.stok = a.stok + d.jumlah WHERE d.id_peminjaman = ?'
            )->execute([$id]);
        }
        $db->prepare('DELETE FROM peminjaman WHERE id_peminjaman = ?')->execute([$id]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

// Menghapus data pengembalian: peminjaman kembali berstatus 'dipinjam' dan stok dikurangi lagi.
function hapus_pengembalian(PDO $db, int $idPengembalian): void
{
    $db->beginTransaction();
    try {
        $pg = one($db, 'SELECT id_peminjaman, kondisi_kembali FROM pengembalian WHERE id_pengembalian = ? FOR UPDATE', [$idPengembalian]);
        if (!$pg) {
            throw new AppError('Data tidak ditemukan.');
        }
        $id = (int)$pg['id_peminjaman'];
        if ($pg['kondisi_kembali'] !== 'hilang') {
            $items = rows(
                $db,
                'SELECT d.id_alat, d.jumlah, a.stok, a.nama_alat
                 FROM detail_peminjaman d JOIN alat a ON a.id_alat = d.id_alat
                 WHERE d.id_peminjaman = ? FOR UPDATE',
                [$id]
            );
            foreach ($items as $it) {
                if ((int)$it['stok'] < (int)$it['jumlah']) {
                    throw new AppError('Tidak bisa dihapus: stok ' . $it['nama_alat'] . ' sudah terpakai peminjaman lain.');
                }
            }
            foreach ($items as $it) {
                $db->prepare('UPDATE alat SET stok = stok - ? WHERE id_alat = ?')->execute([$it['jumlah'], $it['id_alat']]);
            }
        }
        $db->prepare("UPDATE peminjaman SET status = 'dipinjam' WHERE id_peminjaman = ?")->execute([$id]);
        $db->prepare('DELETE FROM pengembalian WHERE id_pengembalian = ?')->execute([$idPengembalian]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}
