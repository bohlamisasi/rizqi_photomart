-- Rizqi Photomart — import pada database kosong (MySQL 8 / MariaDB XAMPP).
-- Tidak menghapus database lama. Backup database sebelumnya sebelum import.
-- Tarif harga_sewa per 6 jam; jadwal pengembalian eksklusif.
CREATE DATABASE IF NOT EXISTS rizqi_photomart CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rizqi_photomart;
SET time_zone = '+07:00';
CREATE TABLE users (
 id_user INT AUTO_INCREMENT PRIMARY KEY,
 nama VARCHAR(100) NOT NULL,
 username VARCHAR(50) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 no_hp VARCHAR(15) NOT NULL,
 role ENUM('admin','user') NOT NULL DEFAULT 'user',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE items (
 id_item INT AUTO_INCREMENT PRIMARY KEY,
 nama_item VARCHAR(100) NOT NULL,
 kategori VARCHAR(50) NOT NULL,
 brand VARCHAR(50) NOT NULL,
 spesifikasi TEXT NOT NULL,
 harga_sewa DECIMAL(12,2) NOT NULL,
 stok INT UNSIGNED NOT NULL DEFAULT 0,
 gambar VARCHAR(255) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CHECK(harga_sewa >= 0),
 INDEX idx_kategori(kategori), INDEX idx_brand(brand)
) ENGINE=InnoDB;
CREATE TABLE booking (
 id_booking INT AUTO_INCREMENT PRIMARY KEY,
 id_user INT NOT NULL,
 id_admin INT NOT NULL,
 tanggal_booking DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 tanggal_ambil DATETIME NOT NULL,
 tanggal_kembali DATETIME NOT NULL,
 total_harga DECIMAL(12,2) NOT NULL,
 redeem_code VARCHAR(32) NOT NULL UNIQUE,
 status_booking ENUM('confirmed','completed','cancelled') NOT NULL DEFAULT 'confirmed',
 FOREIGN KEY(id_user) REFERENCES users(id_user) ON DELETE RESTRICT ON UPDATE CASCADE,
 FOREIGN KEY(id_admin) REFERENCES users(id_user) ON DELETE RESTRICT ON UPDATE CASCADE,
 CHECK(tanggal_kembali > tanggal_ambil), CHECK(total_harga >= 0),
 INDEX idx_jadwal_booking(status_booking,tanggal_ambil,tanggal_kembali)
) ENGINE=InnoDB;
CREATE TABLE booking_detail (
 id_detail INT AUTO_INCREMENT PRIMARY KEY,
 id_booking INT NOT NULL,
 id_item INT NOT NULL,
 jumlah INT UNSIGNED NOT NULL DEFAULT 1,
 harga_sewa DECIMAL(12,2) NOT NULL,
 subtotal DECIMAL(12,2) NOT NULL,
 FOREIGN KEY(id_booking) REFERENCES booking(id_booking) ON DELETE CASCADE ON UPDATE CASCADE,
 FOREIGN KEY(id_item) REFERENCES items(id_item) ON DELETE RESTRICT ON UPDATE CASCADE,
 UNIQUE(id_booking,id_item), INDEX idx_item_booking(id_item,id_booking),
 CHECK(jumlah>0), CHECK(harga_sewa>=0), CHECK(subtotal>=0)
) ENGINE=InnoDB;
START TRANSACTION;
-- Akun contoh: admin / Admin123!, user / User123! (khusus lokal/demo).
INSERT INTO users(id_user,nama,username,password,no_hp,role) VALUES
(1,'Admin Photomart','admin','$2y$12$OcdyvB71y6rtxIZMp/MEU.mK.JoSYGZ9KgRPMBspwlo4brSbA8kfK','080000000001','admin'),
(2,'Customer Demo','user','$2y$12$9wXKCom67/oo3rpm5.fTluLU6DBq/Mt1U349ysVhlQdqnEpgh72i6','080000000002','user');
-- Nama produk dipertahankan sesuai desain. Stok hanya contoh.
INSERT INTO items(id_item,nama_item,kategori,brand,spesifikasi,harga_sewa,stok,gambar) VALUES
(1,'Sony G 18-108','Lensa','Sony',CONCAT('e-mount',CHAR(10),'Apsc lens'),40000,3,'sony-g.jpg'),
(2,'Sony A6400','Kamera','Sony',CONCAT('e-mount',CHAR(10),'Apsc Format'),50000,3,'sony-a6400.jpg'),
(3,'Sony NP FW 50','Baterai','Sony',CONCAT('Sony batery',CHAR(10),'1020mAh (7.3Wh)'),20000,5,'sony-npfw50.jpg');
-- Contoh booking: dua hari setelah waktu import, 10:00 sampai 16:00.
INSERT INTO booking(id_booking,id_user,id_admin,tanggal_ambil,tanggal_kembali,total_harga,redeem_code,status_booking)
VALUES(1,2,1,TIMESTAMP(DATE_ADD(CURDATE(),INTERVAL 2 DAY),'10:00:00'),TIMESTAMP(DATE_ADD(CURDATE(),INTERVAL 2 DAY),'16:00:00'),90000,'DEMO-2026-0001','confirmed');
INSERT INTO booking_detail(id_booking,id_item,jumlah,harga_sewa,subtotal) VALUES(1,1,1,40000,40000),(1,2,1,50000,50000);
COMMIT;
