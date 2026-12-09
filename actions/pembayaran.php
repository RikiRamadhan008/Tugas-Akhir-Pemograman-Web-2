<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
requireAuth();
requirePostCsrf('pages/pembayaran/index.php');

$pdo    = getDB();
$action = trim((string) ($_POST['action'] ?? ''));
$user   = currentUser();
$userId = $user ? (int) $user['id'] : null;

if ($action !== 'create') {
    setFlash('danger', 'Aksi pembayaran tidak valid.');
    redirect('pages/pembayaran/index.php');
}

$idTransaksi       = (int) ($_POST['id_transaksi'] ?? 0);
$uangBayarRaw      = $_POST['uang_bayar'] ?? '';
$tanggalPembayaran = trim((string) ($_POST['tanggal_pembayaran'] ?? ''));

if ($idTransaksi <= 0) {
    setFlash('danger', 'Silakan pilih transaksi yang akan dibayar.');
    redirect('pages/pembayaran/index.php');
}

if (!is_numeric($uangBayarRaw) || (float) $uangBayarRaw <= 0) {
    setFlash('danger', 'Nominal uang pembayaran harus berupa angka lebih dari 0.');
    redirect('pages/pembayaran/index.php?transaksi=' . $idTransaksi);
}

$uangBayar = round((float) $uangBayarRaw, 2);


if ($tanggalPembayaran !== '') {
    $normalized = str_replace('T', ' ', $tanggalPembayaran);
    $ts = strtotime($normalized);
    if ($ts === false) {
        setFlash('danger', 'Format tanggal pembayaran tidak valid.');
        redirect('pages/pembayaran/index.php?transaksi=' . $idTransaksi);
    }
    $tglBayarSql = date('Y-m-d H:i:s', $ts);
} else {
    $tglBayarSql = date('Y-m-d H:i:s');
}

try {
    $pdo->beginTransaction();

   
    $stmtTrx = $pdo->prepare('
        SELECT t.id_transaksi, t.kode_transaksi, t.total_harga, p.nama_pelanggan
        FROM transaksi t
        INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
        WHERE t.id_transaksi = ?
        FOR UPDATE
    ');
    $stmtTrx->execute([$idTransaksi]);
    $trx = $stmtTrx->fetch();

    if (!$trx) {
        $pdo->rollBack();
        setFlash('danger', 'Transaksi tidak ditemukan.');
        redirect('pages/pembayaran/index.php');
    }

   
    $stmtCheck = $pdo->prepare('SELECT id_pembayaran FROM pembayaran WHERE id_transaksi = ? LIMIT 1');
    $stmtCheck->execute([$idTransaksi]);
    if ($stmtCheck->fetch()) {
        $pdo->rollBack();
        setFlash('warning', 'Transaksi ' . $trx['kode_transaksi'] . ' sudah dibayar (Lunas). Pembayaran hanya dapat dilakukan satu kali.');
        redirect('pages/pembayaran/index.php');
    }

    $totalTagihan = round((float) $trx['total_harga'], 2);

  
    if ($uangBayar < $totalTagihan) {
        $pdo->rollBack();
        $kurang = $totalTagihan - $uangBayar;
        setFlash('danger', 'Uang pembayaran kurang ' . formatRupiah($kurang) . ' dari total tagihan (' . formatRupiah($totalTagihan) . ').');
        redirect('pages/pembayaran/index.php?transaksi=' . $idTransaksi);
    }

   
    $kembalian = round($uangBayar - $totalTagihan, 2);

    $stmtInsert = $pdo->prepare('
        INSERT INTO pembayaran (id_transaksi, id_user, total_tagihan, uang_bayar, kembalian, tanggal_pembayaran)
        VALUES (?, ?, ?, ?, ?, ?)
    ');
    $stmtInsert->execute([
        $idTransaksi,
        $userId,
        $totalTagihan,
        $uangBayar,
        $kembalian,
        $tglBayarSql,
    ]);

    $pdo->commit();

    setFlash(
        'success',
        'Pembayaran untuk ' . $trx['kode_transaksi'] . ' (' . $trx['nama_pelanggan'] . ') berhasil disimpan! Kembalian: ' . formatRupiah($kembalian) . '.'
    );
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[Pembayaran Create Error] ' . $e->getMessage());
    if ($e->getCode() === '23000') {
        setFlash('warning', 'Transaksi ini sudah memiliki catatan pembayaran.');
    } else {
        setFlash('danger', 'Terjadi kesalahan saat menyimpan pembayaran.');
    }
}

redirect('pages/pembayaran/index.php');
