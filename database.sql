-- =========================================================
-- Database: SweetRank
-- SPK Rekomendasi Menu Donat & Bomboloni (Metode SAW)
--
-- Import file ini via phpMyAdmin atau:  mysql -u root < database.sql
--
-- PERHATIAN: file ini MENGHAPUS lalu membuat ulang database db_spk_donat.
-- Semua data lama di database tersebut akan hilang.
-- Kalau tidak ingin data lama hilang, hapus baris DROP DATABASE di bawah.
-- =========================================================

DROP DATABASE IF EXISTS db_spk_donat;
CREATE DATABASE db_spk_donat
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;
USE db_spk_donat;

-- =========================================================
-- 1. Tabel Admin
-- =========================================================
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default admin: username = admin, password = admin123 (bcrypt hash)
INSERT INTO admin (nama_lengkap, username, password) VALUES
('Administrator', 'admin', '$2y$10$0j1I.cjJVc8Mc2YtJ2COwuiMigBHrQ37YsiLJGNEaAev6Ix9EJCdu');

-- =========================================================
-- 2. Tabel Kategori
-- =========================================================
CREATE TABLE IF NOT EXISTS kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL
);

INSERT INTO kategori (nama_kategori) VALUES ('Donat'), ('Bomboloni');

-- =========================================================
-- 3. Tabel Pengaturan (info toko: alamat, jam operasional)
-- =========================================================
CREATE TABLE IF NOT EXISTS pengaturan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_toko VARCHAR(100) NOT NULL,
    alamat TEXT,
    jam_buka TIME NOT NULL,
    jam_tutup TIME NOT NULL
);

INSERT INTO pengaturan (nama_toko, alamat, jam_buka, jam_tutup) VALUES
('SweetRank', 'Pangkalan Jati, Kec. Cinere, Kota Depok, Jawa Barat', '06:00:00', '22:00:00');

-- =========================================================
-- 4. Tabel Menu
-- =========================================================
CREATE TABLE IF NOT EXISTS menu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori_id INT NOT NULL,
    nama_menu VARCHAR(100) NOT NULL,
    harga DECIMAL(10,2) NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    stok_minimum INT NOT NULL DEFAULT 5,
    deskripsi TEXT,
    gambar VARCHAR(255) DEFAULT NULL,
    is_favorit TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('aktif','nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- =========================================================
-- 5. Tabel Penjualan (header transaksi)
-- =========================================================
CREATE TABLE IF NOT EXISTS penjualan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanggal_penjualan DATE NOT NULL,
    total_pendapatan DECIMAL(12,2) DEFAULT 0,
    keterangan VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =========================================================
-- 6. Tabel Detail Penjualan
-- =========================================================
CREATE TABLE IF NOT EXISTS detail_penjualan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    penjualan_id INT NOT NULL,
    menu_id INT NOT NULL,
    jumlah_terjual INT NOT NULL,
    harga_satuan DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (penjualan_id) REFERENCES penjualan(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (menu_id) REFERENCES menu(id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- =========================================================
-- 7. Tabel Kriteria SAW
-- =========================================================
CREATE TABLE IF NOT EXISTS kriteria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_kriteria VARCHAR(10) NOT NULL UNIQUE,
    nama_kriteria VARCHAR(100) NOT NULL,
    tipe ENUM('benefit','cost') NOT NULL,
    bobot DECIMAL(4,3) NOT NULL
);

INSERT INTO kriteria (kode_kriteria, nama_kriteria, tipe, bobot) VALUES
('C1', 'Jumlah Penjualan',    'benefit', 0.40),
('C2', 'Frekuensi Transaksi', 'benefit', 0.15),
('C3', 'Perputaran Stok',     'benefit', 0.20),
('C4', 'Harga',               'cost',    0.25);

-- =========================================================
-- 8. Tabel Hasil SAW (riwayat hasil perhitungan per periode)
--    Nama kolom mengikuti kriteria di config/saw.php:
--      c1_terjual    = C1 Jumlah Penjualan
--      c2_frekuensi  = C2 Frekuensi Transaksi
--      c3_perputaran = C3 Perputaran Stok (%)
-- =========================================================
CREATE TABLE IF NOT EXISTS hasil_saw (
    id INT AUTO_INCREMENT PRIMARY KEY,
    menu_id INT NOT NULL,
    periode VARCHAR(20) NOT NULL,
    c1_terjual DECIMAL(12,3) NOT NULL DEFAULT 0,
    c2_frekuensi DECIMAL(12,3) NOT NULL DEFAULT 0,
    c3_perputaran DECIMAL(12,3) NOT NULL DEFAULT 0,
    nilai_preferensi DECIMAL(10,5) NOT NULL DEFAULT 0,
    ranking INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (menu_id) REFERENCES menu(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE KEY uq_hasil (menu_id, periode)
);

-- =========================================================
-- 9. Tabel Percobaan Login (untuk pembatasan percobaan login)
-- =========================================================
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    username VARCHAR(50) NOT NULL DEFAULT '',
    berhasil TINYINT(1) NOT NULL DEFAULT 0,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_time (ip_address, attempted_at),
    INDEX idx_username_time (username, attempted_at)
);

-- =========================================================
-- 9. Data Menu: Donat (15 varian) + Bomboloni (3 varian)
--    Harga semua Rp 2.500. Gambar ada di folder /uploads/
--    is_favorit = 1 untuk: Bomboloni Coklat, Donat Tiramisu,
--    Donat Green Tea, Donat Coklat Oreo
-- =========================================================
INSERT INTO menu (kategori_id, nama_menu, harga, stok, stok_minimum, deskripsi, gambar, is_favorit, status) VALUES
-- Donat (kategori_id = 1) -> id 1..15
(1, 'Donat Mesis Coklat',        2500, 20, 5, 'Donat lembut dengan taburan mesis coklat', 'mesis_coklat.jpg', 0, 'aktif'),
(1, 'Donat Strawberry',          2500, 20, 5, 'Donat dengan glaze strawberry segar', 'strawberry.jpg', 0, 'aktif'),
(1, 'Donat Green Tea',           2500, 20, 5, 'Donat dengan glaze green tea premium', 'green_tea.jpg', 1, 'aktif'),
(1, 'Donat Taro',                2500, 20, 5, 'Donat dengan glaze ungu rasa taro', 'taro.jpg', 0, 'aktif'),
(1, 'Donat Bubble Gum',          2500, 20, 5, 'Donat dengan glaze warna-warni rasa bubble gum', 'bubble_gum.jpg', 0, 'aktif'),
(1, 'Donat Vanilla',             2500, 20, 5, 'Donat dengan topping krim vanilla', 'vanilla.jpg', 0, 'aktif'),
(1, 'Donat Mesis Warna-warni',   2500, 20, 5, 'Donat dengan taburan mesis warna-warni', 'mesis_warna_warni.jpg', 0, 'aktif'),
(1, 'Donat Kacang Coklat',       2500, 20, 5, 'Donat coklat dengan taburan kacang', 'coklat_kacang.jpg', 0, 'aktif'),
(1, 'Donat Cream Keju',          2500, 20, 5, 'Donat dengan topping keju parut lembut', 'cream_keju.jpg', 0, 'aktif'),
(1, 'Donat Coklat',              2500, 20, 5, 'Donat dengan lapisan coklat manis', 'coklat.jpg', 0, 'aktif'),
(1, 'Donat Coklat Oreo',         2500, 20, 5, 'Donat coklat dengan taburan oreo', 'coklat_oreo.jpg', 1, 'aktif'),
(1, 'Donat Mesis Coklat Keju',   2500, 20, 5, 'Donat dengan mesis coklat dan keju', 'cream_keju.jpg', 0, 'aktif'),
(1, 'Donat Mesis Coklat Kacang', 2500, 20, 5, 'Donat dengan mesis coklat dan kacang', 'mesis_kacang_coklat.jpg', 0, 'aktif'),
(1, 'Donat Tiramisu',            2500, 20, 5, 'Donat dengan topping bubuk tiramisu', 'tiramisu.jpg', 1, 'aktif'),
(1, 'Donat Coklat Keju',         2500, 20, 5, 'Donat coklat dengan taburan keju', 'coklat_keju.jpg', 0, 'aktif'),

-- Bomboloni (kategori_id = 2) -> id 16..18
(2, 'Bomboloni Coklat',          2500, 15, 5, 'Bomboloni isi coklat lumer', 'bomboloni_coklat.jpg', 1, 'aktif'),
(2, 'Bomboloni Strawberry',      2500, 15, 5, 'Bomboloni isi selai strawberry', 'bomboloni_strawberry.jpg', 0, 'aktif'),
(2, 'Bomboloni Blueberry',       2500, 15, 5, 'Bomboloni isi krim keju & blueberry', 'bomboloni_blubbery.jpg', 0, 'aktif');

-- =========================================================
-- 10. Contoh data transaksi (boleh dihapus, untuk testing SAW)
--     id menu mengikuti urutan insert di atas (1-18)
-- =========================================================
INSERT INTO penjualan (tanggal_penjualan, total_pendapatan, keterangan) VALUES
('2026-06-01', 0, 'Penjualan harian'),
('2026-06-02', 0, 'Penjualan harian'),
('2026-06-03', 0, 'Penjualan harian');

-- Favorit (Bomboloni Coklat=16, Donat Tiramisu=14, Green Tea=3, Coklat Oreo=11) terjual lebih banyak
INSERT INTO detail_penjualan (penjualan_id, menu_id, jumlah_terjual, harga_satuan, subtotal) VALUES
(1, 16, 15, 2500, 37500),
(1, 14, 12, 2500, 30000),
(1, 3,  10, 2500, 25000),
(1, 11, 9,  2500, 22500),
(1, 1,  5,  2500, 12500),
(2, 16, 14, 2500, 35000),
(2, 14, 11, 2500, 27500),
(2, 3,  9,  2500, 22500),
(2, 17, 4,  2500, 10000),
(2, 2,  6,  2500, 15000),
(3, 16, 13, 2500, 32500),
(3, 11, 8,  2500, 20000),
(3, 3,  8,  2500, 20000),
(3, 14, 10, 2500, 25000),
(3, 18, 3,  2500, 7500);

-- Update total pendapatan tiap transaksi berdasarkan detail
UPDATE penjualan p
SET total_pendapatan = (
    SELECT COALESCE(SUM(subtotal),0) FROM detail_penjualan dp WHERE dp.penjualan_id = p.id
);
