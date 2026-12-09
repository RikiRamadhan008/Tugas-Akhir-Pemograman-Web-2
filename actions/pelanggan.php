<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
requireAuth();
requirePostCsrf('pages/pelanggan/index.php');

$pdo    = getDB();
$action = trim((string) ($_POST['action'] ?? ''));

switch ($action) {
    case 'create':
        $nama   = trim((string) ($_POST['nama_pelanggan'] ?? ''));
        $noHp   = trim((string) ($_POST['no_hp'] ?? ''));
        $alamat = trim((string) ($_POST['alamat'] ?? ''));

        if ($nama === '' || $noHp === '' || $alamat === '') {
            setFlash('danger', 'Nama pelanggan, nomor HP, dan alamat wajib diisi.');
            redirect('pages/pelanggan/index.php');
        }

        if (mb_strlen($nama) > 100) {
            setFlash('danger', 'Nama pelanggan maksimal 100 karakter.');
            redirect('pages/pelanggan/index.php');
        }

        if (!preg_match('/^[0-9+\-\s()]{8,20}$/', $noHp)) {
            setFlash('danger', 'Format nomor HP tidak valid (8–20 karakter angka).');
            redirect('pages/pelanggan/index.php');
        }

        try {
            $kode = generateKodePelanggan($pdo);
            $stmt = $pdo->prepare('
                INSERT INTO pelanggan (kode_pelanggan, nama_pelanggan, no_hp, alamat)
                VALUES (?, ?, ?, ?)
            ');
            $stmt->execute([$kode, $nama, $noHp, $alamat]);

            setFlash('success', 'Data pelanggan "' . $nama . '" (' . $kode . ') berhasil ditambahkan.');
        } catch (PDOException $e) {
            error_log('[Pelanggan Create Error] ' . $e->getMessage());
            setFlash('danger', 'Terjadi kesalahan saat menyimpan data pelanggan.');
        }
        redirect('pages/pelanggan/index.php');

    case 'update':
        $id     = (int) ($_POST['id_pelanggan'] ?? 0);
        $nama   = trim((string) ($_POST['nama_pelanggan'] ?? ''));
        $noHp   = trim((string) ($_POST['no_hp'] ?? ''));
        $alamat = trim((string) ($_POST['alamat'] ?? ''));

        if ($id <= 0) {
            setFlash('danger', 'ID pelanggan tidak valid.');
            redirect('pages/pelanggan/index.php');
        }

        if ($nama === '' || $noHp === '' || $alamat === '') {
            setFlash('danger', 'Nama pelanggan, nomor HP, dan alamat wajib diisi.');
            redirect('pages/pelanggan/index.php?edit=' . $id);
        }

        if (mb_strlen($nama) > 100) {
            setFlash('danger', 'Nama pelanggan maksimal 100 karakter.');
            redirect('pages/pelanggan/index.php?edit=' . $id);
        }

        if (!preg_match('/^[0-9+\-\s()]{8,20}$/', $noHp)) {
            setFlash('danger', 'Format nomor HP tidak valid (8–20 karakter angka).');
            redirect('pages/pelanggan/index.php?edit=' . $id);
        }

        try {
            $check = $pdo->prepare('SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = ?');
            $check->execute([$id]);
            if (!$check->fetch()) {
                setFlash('danger', 'Data pelanggan tidak ditemukan.');
                redirect('pages/pelanggan/index.php');
            }

            $stmt = $pdo->prepare('
                UPDATE pelanggan
                SET nama_pelanggan = ?, no_hp = ?, alamat = ?
                WHERE id_pelanggan = ?
            ');
            $stmt->execute([$nama, $noHp, $alamat, $id]);

            setFlash('success', 'Data pelanggan "' . $nama . '" berhasil diperbarui.');
        } catch (PDOException $e) {
            error_log('[Pelanggan Update Error] ' . $e->getMessage());
            setFlash('danger', 'Terjadi kesalahan saat memperbarui data pelanggan.');
        }
        redirect('pages/pelanggan/index.php');

    case 'delete':
        
        if (!isAdmin()) {
            setFlash('danger', 'Anda tidak memiliki hak akses untuk menghapus pelanggan.');
            redirect('pages/pelanggan/index.php');
        }

        $id = (int) ($_POST['id_pelanggan'] ?? 0);
        if ($id <= 0) {
            setFlash('danger', 'ID pelanggan tidak valid.');
            redirect('pages/pelanggan/index.php');
        }

        try {
           
            $relStmt = $pdo->prepare('SELECT COUNT(*) FROM transaksi WHERE id_pelanggan = ?');
            $relStmt->execute([$id]);
            if ((int) $relStmt->fetchColumn() > 0) {
                setFlash('warning', 'Pelanggan tidak dapat dihapus karena masih memiliki riwayat transaksi laundry.');
                redirect('pages/pelanggan/index.php');
            }

            $stmt = $pdo->prepare('DELETE FROM pelanggan WHERE id_pelanggan = ?');
            $stmt->execute([$id]);

            if ($stmt->rowCount() > 0) {
                setFlash('success', 'Data pelanggan berhasil dihapus.');
            } else {
                setFlash('warning', 'Data pelanggan tidak ditemukan.');
            }
        } catch (PDOException $e) {
            error_log('[Pelanggan Delete Error] ' . $e->getMessage());
            setFlash('danger', 'Gagal menghapus pelanggan karena masih terhubung dengan data lain.');
        }
        redirect('pages/pelanggan/index.php');

    default:
        setFlash('danger', 'Aksi tidak dikenali.');
        redirect('pages/pelanggan/index.php');
}
