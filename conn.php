<?php
// Konfigurasi XAMPP (ubah jika pengaturan MySQL berbeda).
date_default_timezone_set('Asia/Jakarta');
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASSWORD = '';
const DB_NAME = 'rizqi_photomart';
const DB_PORT = 3306;
// Isi data toko. Nomor WhatsApp memakai format 628... tanpa tanda +.
const SHOP_WHATSAPP = '';
const SHOP_INSTAGRAM = '';
const SHOP_ADDRESS = '';
const SHOP_MAP_URL = '';
const RENTAL_HOURS = 6;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $koneksi = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, DB_PORT);
    $koneksi->set_charset('utf8mb4');
    $koneksi->query("SET time_zone = '+07:00'");
} catch (Throwable $ex) {
    error_log($ex->getMessage());
    http_response_code(503);
    exit('Koneksi database gagal. Aktifkan MySQL dan import database/photomart.sql melalui phpMyAdmin. Periksa conn.php.');
}
