<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
requireAuth();
requirePostCsrf('pages/transaksi/index.php');

$pdo    = getDB();
$action = trim((string) ($_POST['action'] ?? ''));
$user   = currentUser();
$userId = $user ? (int) $user['id'] : null;

$validJenis  = array_keys(LAUNDRY_TYPES);
$validStatus = LAUNDRY_STATUSES;

switch ($action) {
    case 'create':
        $idPelanggan    = (int) ($_POST['id_pelanggan'] ?? 0);
        $jenisLaundry   = trim((string) ($_POST['jenis_laundry'] ?? ''));
        $berat          = (float) ($_POST['berat'] ?? 0);
        $hargaPerKg     = (float) ($_POST['harga_per_kg'] ?? 0);
        $tanggalMasuk   = trim((string) ($_POST['tanggal_masuk'] ?? ''));
        $tanggalSelesai = trim((string) ($_POST['tanggal_selesai'] ?? ''));
        $status         = trim((string) ($_POST['status'] ?? 'Proses'));

        if ($idPelanggan <= 0) {
            setFlash('danger', 'Silakan pilih pelanggan terlebih dahulu.');
            redirect('pages/transaksi/index.php');
        }

        if (!in_array($jenisLaundry, $validJenis, true)) {
            setFlash('danger', 'Jenis laundry yang dipilih tidak valid.');
            redirect('pages/transaksi/index.php');
        }

        if ($berat <= 0 || $berat > 9999) {
            setFlash('danger', 'Berat laundry harus lebih dari 0 kg.');
            redirect('pages/transaksi/index.php');
        }

        if ($hargaPerKg <= 0) {
            setFlash('danger', 'Harga per kilogram harus lebih dari 0.');
            redirect('pages/transaksi/index.php');
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMasuk) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSelesai)) {
            setFlash('danger', 'Format tanggal masuk atau tanggal selesai tidak valid.');
            redirect('pages/transaksi/index.php');
        }

        if ($tanggalSelesai < $tanggalMasuk) {
            setFlash('danger', 'Tanggal selesai tidak boleh lebih awal dari tanggal masuk.');
            redirect('pages/transaksi/index.php');
        }

        if (!in_array($status, $validStatus, true)) {
            setFlash('danger', 'Status laundry tidak valid.');
            redirect('pages/transaksi/index.php');
        }

        
        $cekPlg = $pdo->prepare('SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = ?');
        $cekPlg->execute([$idPelanggan]);
        if (!$cekPlg->fetch()) {
            setFlash('danger', 'Pelanggan yang dipilih tidak ditemukan.');
            redirect('pages/transaksi/index.php');
        }

       
        $totalHarga = round($berat * $hargaPerKg, 2);

        try {
            $kodeTransaksi = generateKodeTransaksi($pdo, $tanggalMasuk);
            $stmt = $pdo->prepare('
                INSERT INTO transaksi (
                    kode_transaksi, id_pelanggan, id_user, jenis_laundry,
                    berat, harga_per_kg, total_harga, tanggal_masuk, tanggal_selesai, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $kodeTransaksi,
                $idPelanggan,
                $userId,
                $jenisLaundry,
                $berat,
                $hargaPerKg,
                $totalHarga,
                $tanggalMasuk,
                $tanggalSelesai,
                $status,
            ]);

            setFlash('success', 'Transaksi ' . $kodeTransaksi . ' berhasil dibuat dengan total ' . formatRupiah($totalHarga) . '.');
        } catch (PDOException $e) {
            error_log('[Transaksi Create Error] ' . $e->getMessage());
            setFlash('danger', 'Gagal menyimpan transaksi. Silakan coba lagi.');
        }
        redirect('pages/transaksi/index.php');

    case 'update':
        $id             = (int) ($_POST['id_transaksi'] ?? 0);
        $idPelanggan    = (int) ($_POST['id_pelanggan'] ?? 0);
        $jenisLaundry   = trim((string) ($_POST['jenis_laundry'] ?? ''));
        $berat          = (float) ($_POST['berat'] ?? 0);
        $hargaPerKg     = (float) ($_POST['harga_per_kg'] ?? 0);
        $tanggalMasuk   = trim((string) ($_POST['tanggal_masuk'] ?? ''));
        $tanggalSelesai = trim((string) ($_POST['tanggal_selesai'] ?? ''));
        $status         = trim((string) ($_POST['status'] ?? 'Proses'));

        if ($id <= 0) {
            setFlash('danger', 'ID transaksi tidak valid.');
            redirect('pages/transaksi/index.php');
        }

        $stmtExist = $pdo->prepare('
            SELECT t.*, pb.id_pembayaran
            FROM transaksi t
            LEFT JOIN pembayaran pb ON pb.id_transaksi = t.id_transaksi
            WHERE t.id_transaksi = ?
            LIMIT 1
        ');
        $stmtExist->execute([$id]);
        $existing = $stmtExist->fetch();

        if (!$existing) {
            setFlash('danger', 'Transaksi tidak ditemukan.');
            redirect('pages/transaksi/index.php');
        }

        if (!in_array($status, $validStatus, true)) {
            setFlash('danger', 'Status laundry tidak valid.');
            redirect('pages/transaksi/index.php?edit=' . $id);
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSelesai)) {
            setFlash('danger', 'Format tanggal selesai tidak valid.');
            redirect('pages/transaksi/index.php?edit=' . $id);
        }

        $isPaid = !empty($existing['id_pembayaran']);

        try {
            if ($isPaid) {
                
                if ($tanggalSelesai < $existing['tanggal_masuk']) {
                    setFlash('danger', 'Tanggal selesai tidak boleh lebih awal dari tanggal masuk.');
                    redirect('pages/transaksi/index.php?edit=' . $id);
                }

                $stmt = $pdo->prepare('
                    UPDATE transaksi
                    SET tanggal_selesai = ?, status = ?
                    WHERE id_transaksi = ?
                ');
                $stmt->execute([$tanggalSelesai, $status, $id]);

                setFlash('success', 'Status dan tanggal selesai transaksi ' . $existing['kode_transaksi'] . ' berhasil diperbarui.');
            } else {
                if ($idPelanggan <= 0 || !in_array($jenisLaundry, $validJenis, true)) {
                    setFlash('danger', 'Pelanggan dan jenis laundry wajib diisi dengan benar.');
                    redirect('pages/transaksi/index.php?edit=' . $id);
                }

                if ($berat <= 0 || $hargaPerKg <= 0) {
                    setFlash('danger', 'Berat dan harga per kg harus lebih dari 0.');
                    redirect('pages/transaksi/index.php?edit=' . $id);
                }

                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMasuk) || $tanggalSelesai < $tanggalMasuk) {
                    setFlash('danger', 'Tanggal masuk / selesai tidak valid.');
                    redirect('pages/transaksi/index.php?edit=' . $id);
                }

                $cekPlg = $pdo->prepare('SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = ?');
                $cekPlg->execute([$idPelanggan]);
                if (!$cekPlg->fetch()) {
                    setFlash('danger', 'Pelanggan tidak ditemukan.');
                    redirect('pages/transaksi/index.php?edit=' . $id);
                }

                $totalHarga = round($berat * $hargaPerKg, 2);

                $stmt = $pdo->prepare('
                    UPDATE transaksi
                    SET id_pelanggan = ?, jenis_laundry = ?, berat = ?, harga_per_kg = ?,
                        total_harga = ?, tanggal_masuk = ?, tanggal_selesai = ?, status = ?
                    WHERE id_transaksi = ?
                ');
                $stmt->execute([
                    $idPelanggan,
                    $jenisLaundry,
                    $berat,
                    $hargaPerKg,
                    $totalHarga,
                    $tanggalMasuk,
                    $tanggalSelesai,
                    $status,
                    $id,
                ]);

                setFlash('success', 'Transaksi ' . $existing['kode_transaksi'] . ' berhasil diperbarui.');
            }
        } catch (PDOException $e) {
            error_log('[Transaksi Update Error] ' . $e->getMessage());
            setFlash('danger', 'Gagal memperbarui transaksi.');
        }
        redirect('pages/transaksi/index.php');

    case 'delete':
        $id = (int) ($_POST['id_transaksi'] ?? 0);
        if ($id <= 0) {
            setFlash('danger', 'ID transaksi tidak valid.');
            redirect('pages/transaksi/index.php');
        }

        try {
            // Cek apakah transaksi sudah dibayar
            $payCheck = $pdo->prepare('SELECT COUNT(*) FROM pembayaran WHERE id_transaksi = ?');
            $payCheck->execute([$id]);
            if ((int) $payCheck->fetchColumn() > 0) {
                setFlash('warning', 'Transaksi yang sudah dibayar (Lunas) tidak dapat dihapus untuk menjaga integritas laporan keuangan.');
                redirect('pages/transaksi/index.php');
            }

            $stmt = $pdo->prepare('DELETE FROM transaksi WHERE id_transaksi = ?');
            $stmt->execute([$id]);

            if ($stmt->rowCount() > 0) {
                setFlash('success', 'Transaksi berhasil dihapus.');
            } else {
                setFlash('warning', 'Transaksi tidak ditemukan.');
            }
        } catch (PDOException $e) {
            error_log('[Transaksi Delete Error] ' . $e->getMessage());
            setFlash('danger', 'Gagal menghapus transaksi.');
        }
        redirect('pages/transaksi/index.php');

    default:
        setFlash('danger', 'Aksi transaksi tidak dikenali.');
        redirect('pages/transaksi/index.php');
}
