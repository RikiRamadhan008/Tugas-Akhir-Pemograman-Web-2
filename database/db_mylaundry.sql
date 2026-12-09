CREATE DATABASE IF NOT EXISTS `db_mylaundry`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `mylaundry`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'kasir') NOT NULL DEFAULT 'kasir',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pelanggan` (
  `id_pelanggan` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_pelanggan` VARCHAR(20) NOT NULL,
  `nama_pelanggan` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `alamat` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pelanggan`),
  UNIQUE KEY `uq_pelanggan_kode` (`kode_pelanggan`),
  KEY `idx_pelanggan_nama` (`nama_pelanggan`),
  KEY `idx_pelanggan_no_hp` (`no_hp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `transaksi` (
  `id_transaksi` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_transaksi` VARCHAR(30) NOT NULL,
  `id_pelanggan` INT UNSIGNED NOT NULL,
  `id_user` INT UNSIGNED DEFAULT NULL,
  `jenis_laundry` ENUM('Cuci Kering', 'Cuci Setrika', 'Setrika', 'Bed Cover', 'Express') NOT NULL,
  `berat` DECIMAL(8,2) NOT NULL,
  `harga_per_kg` DECIMAL(12,2) NOT NULL,
  `total_harga` DECIMAL(14,2) NOT NULL,
  `tanggal_masuk` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `status` ENUM('Proses', 'Dicuci', 'Siap Diambil', 'Selesai') NOT NULL DEFAULT 'Proses',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_transaksi`),
  UNIQUE KEY `uq_transaksi_kode` (`kode_transaksi`),
  KEY `idx_transaksi_pelanggan` (`id_pelanggan`),
  KEY `idx_transaksi_user` (`id_user`),
  KEY `idx_transaksi_tanggal_masuk` (`tanggal_masuk`),
  KEY `idx_transaksi_status` (`status`),
  CONSTRAINT `fk_transaksi_pelanggan`
    FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_transaksi_user`
    FOREIGN KEY (`id_user`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pembayaran` (
  `id_pembayaran` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_transaksi` INT UNSIGNED NOT NULL,
  `id_user` INT UNSIGNED DEFAULT NULL,
  `total_tagihan` DECIMAL(14,2) NOT NULL,
  `uang_bayar` DECIMAL(14,2) NOT NULL,
  `kembalian` DECIMAL(14,2) NOT NULL,
  `tanggal_pembayaran` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pembayaran`),
  UNIQUE KEY `uq_pembayaran_transaksi` (`id_transaksi`),
  KEY `idx_pembayaran_user` (`id_user`),
  KEY `idx_pembayaran_tanggal` (`tanggal_pembayaran`),
  CONSTRAINT `fk_pembayaran_transaksi`
    FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_pembayaran_user`
    FOREIGN KEY (`id_user`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`nama_lengkap`, `username`, `password`, `role`) VALUES
  ('Administrator', 'admin', '$2y$12$QdxQvw5f4gE7JbJ8nwMLZejj.weuFRkVn7Hnlna9lmo9vKLb0vO5y', 'admin'),
  ('Kasir', 'kasir', '$2y$12$WooIsbS5bJI4HlxfEojMQO6GPFb7686VG2Ue9vT4N/Z8x4JBbmMLq', 'kasir')
ON DUPLICATE KEY UPDATE `username` = `username`;
