-- Database schema untuk sistem monitoring pemesanan kegiatan
CREATE DATABASE IF NOT EXISTS `pln_monitoring` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `pln_monitoring`;

CREATE TABLE IF NOT EXISTS `kegiatan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(191) NOT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `vendor` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(191) NOT NULL,
  `kontak` VARCHAR(191) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `pack` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(191) NOT NULL,
  `harga` DECIMAL(12,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `pemesanan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` INT UNSIGNED NOT NULL,
  `pack_id` INT UNSIGNED NOT NULL,
  `vendor_id` INT UNSIGNED NOT NULL,
  `jumlah_pack` INT UNSIGNED NOT NULL DEFAULT 1,
  `total_tagihan` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `total_bayar` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `status_pembayaran` ENUM('Belum Lunas','Lunas') NOT NULL DEFAULT 'Belum Lunas',
  `tanggal_pemesanan` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX (`kegiatan_id`),
  INDEX (`vendor_id`),
  INDEX (`pack_id`),
  CONSTRAINT `pemesanan_kegiatan_fk` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `pemesanan_pack_fk` FOREIGN KEY (`pack_id`) REFERENCES `pack`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `pemesanan_vendor_fk` FOREIGN KEY (`vendor_id`) REFERENCES `vendor`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `kegiatan` (`nama`, `deskripsi`) VALUES
  ('Pelatihan Digital Marketing', 'Program pelatihan untuk pemasaran digital.'),
  ('Seminar Keuangan', 'Seminar untuk pengelolaan keuangan usaha kecil.'),
  ('Workshop Manajemen Proyek', 'Pelatihan teknik manajemen proyek modern.');

INSERT INTO `vendor` (`nama`, `kontak`) VALUES
  ('Vendor A', 'vendorA@example.com'),
  ('Vendor B', 'vendorB@example.com'),
  ('Vendor C', 'vendorC@example.com');

INSERT INTO `pack` (`nama`, `harga`) VALUES
  ('Pack Basic', 1500000),
  ('Pack Standard', 2500000),
  ('Pack Premium', 4000000);

INSERT INTO `pemesanan` (`kegiatan_id`, `pack_id`, `vendor_id`, `jumlah_pack`, `total_tagihan`, `total_bayar`, `status_pembayaran`, `tanggal_pemesanan`) VALUES
  (1, 1, 1, 2, 3000000, 3000000, 'Lunas', '2026-06-01'),
  (2, 2, 2, 1, 2500000, 1250000, 'Belum Lunas', '2026-06-02'),
  (3, 3, 3, 1, 4000000, 4000000, 'Lunas', '2026-06-03'),
  (1, 2, 1, 3, 7500000, 5000000, 'Belum Lunas', '2026-06-03');
