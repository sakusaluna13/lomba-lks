
-- =====================================================
-- DATABASE: KALA-RASA
-- SISTEM INFORMASI PEMESANAN DAN PENGELOLAAN RESTORAN
-- =====================================================

CREATE DATABASE IF NOT EXISTS kala_rasa
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE kala_rasa;

-- =====================================================
-- 1. TABEL USERS
-- =====================================================

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    no_hp VARCHAR(20),
    alamat TEXT,
    role ENUM('customer','admin','produksi')
        NOT NULL DEFAULT 'customer',
    status ENUM('aktif','nonaktif')
        NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- 2. TABEL KATEGORI MENU
-- =====================================================

CREATE TABLE IF NOT EXISTS kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- 3. TABEL MENU
-- =====================================================

CREATE TABLE IF NOT EXISTS menu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori_id INT NOT NULL,
    nama_menu VARCHAR(150) NOT NULL,
    deskripsi TEXT,
    harga DECIMAL(12,2) NOT NULL DEFAULT 0,
    gambar VARCHAR(255),
    jenis ENUM('makanan','minuman') NOT NULL,
    bagian_produksi ENUM('dapur','bar') NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    status ENUM('tersedia','habis')
        NOT NULL DEFAULT 'tersedia',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (kategori_id)
        REFERENCES kategori(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================
-- 4. TABEL MEJA
-- =====================================================

CREATE TABLE IF NOT EXISTS meja (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nomor_meja VARCHAR(20) NOT NULL UNIQUE,
    kapasitas INT NOT NULL DEFAULT 2,
    status ENUM('tersedia','digunakan')
        NOT NULL DEFAULT 'tersedia',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- 5. TABEL PESANAN
-- =====================================================

CREATE TABLE IF NOT EXISTS pesanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_pesanan VARCHAR(30) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    meja_id INT NULL,

    tipe_pesanan ENUM('dine_in','take_away')
        NOT NULL DEFAULT 'dine_in',

    total_harga DECIMAL(12,2) NOT NULL DEFAULT 0,
    catatan TEXT,

    status ENUM(
        'menunggu_pembayaran',
        'menunggu_konfirmasi',
        'diproses',
        'siap_disajikan',
        'selesai',
        'dibatalkan'
    ) NOT NULL DEFAULT 'menunggu_pembayaran',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    FOREIGN KEY (meja_id)
        REFERENCES meja(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================
-- 6. TABEL DETAIL PESANAN
-- =====================================================

CREATE TABLE IF NOT EXISTS detail_pesanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT NOT NULL,
    menu_id INT NOT NULL,

    jumlah INT NOT NULL DEFAULT 1,
    harga DECIMAL(12,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,

    catatan TEXT,

    status_produksi ENUM(
        'menunggu',
        'diproses',
        'selesai'
    ) NOT NULL DEFAULT 'menunggu',

    bagian_produksi ENUM('dapur','bar') NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (pesanan_id)
        REFERENCES pesanan(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    FOREIGN KEY (menu_id)
        REFERENCES menu(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================
-- 7. TABEL PEMBAYARAN
-- =====================================================

CREATE TABLE IF NOT EXISTS pembayaran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT NOT NULL,

    metode_pembayaran ENUM(
        'tunai',
        'transfer',
        'qris'
    ) NOT NULL,

    jumlah_bayar DECIMAL(12,2) NOT NULL DEFAULT 0,
    bukti_pembayaran VARCHAR(255),

    status ENUM(
        'menunggu',
        'berhasil',
        'ditolak'
    ) NOT NULL DEFAULT 'menunggu',

    tanggal_pembayaran DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (pesanan_id)
        REFERENCES pesanan(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- 8. TABEL STOK
-- =====================================================

CREATE TABLE IF NOT EXISTS stok (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_bahan VARCHAR(150) NOT NULL,
    satuan VARCHAR(30) NOT NULL,
    jumlah DECIMAL(12,2) NOT NULL DEFAULT 0,
    stok_minimum DECIMAL(12,2) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- 9. TABEL RIWAYAT PERUBAHAN STOK
-- =====================================================

CREATE TABLE IF NOT EXISTS riwayat_stok (
    id INT AUTO_INCREMENT PRIMARY KEY,
    stok_id INT NOT NULL,
    user_id INT NOT NULL,

    jenis ENUM('masuk','keluar','penyesuaian') NOT NULL,
    jumlah DECIMAL(12,2) NOT NULL,
    keterangan TEXT,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (stok_id)
        REFERENCES stok(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================
-- 10. TABEL NOTIFIKASI
-- =====================================================

CREATE TABLE IF NOT EXISTS notifikasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    pesanan_id INT NULL,

    judul VARCHAR(150) NOT NULL,
    pesan TEXT NOT NULL,

    status ENUM('belum_dibaca','dibaca')
        NOT NULL DEFAULT 'belum_dibaca',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    FOREIGN KEY (pesanan_id)
        REFERENCES pesanan(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================
-- 11. DATA AWAL KATEGORI
-- =====================================================

INSERT INTO kategori (nama_kategori, deskripsi) VALUES
('Makanan Utama', 'Menu makanan utama'),
('Makanan Ringan', 'Menu makanan ringan'),
('Minuman Dingin', 'Aneka minuman dingin'),
('Minuman Panas', 'Aneka minuman panas');

-- =====================================================
-- 12. DATA AWAL MEJA
-- =====================================================

INSERT INTO meja (nomor_meja, kapasitas) VALUES
('M01', 2),
('M02', 2),
('M03', 4),
('M04', 4),
('M05', 6),
('M06', 6);

-- =====================================================
-- DATABASE KALA-RASA SELESAI
-- =====================================================
