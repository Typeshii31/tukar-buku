-- Basis Data TukarBuku (Sesuai SRS & Desain Sistem)
CREATE DATABASE IF NOT EXISTS db_tukar_buku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_tukar_buku;

-- Tabel Users
CREATE TABLE IF NOT EXISTS users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    npm VARCHAR(20) NOT NULL UNIQUE,
    program_studi VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    whatsapp VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    foto_ktm VARCHAR(255) DEFAULT NULL,
    role ENUM('Member', 'Admin') NOT NULL DEFAULT 'Member',
    status_akun ENUM('Pending', 'Terverifikasi', 'Ditolak') NOT NULL DEFAULT 'Pending',
    alasan_penolakan TEXT DEFAULT NULL,
    verified_by INT(11) DEFAULT NULL,
    verified_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel Categories
CREATE TABLE IF NOT EXISTS categories (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL UNIQUE,
    deskripsi VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

-- Tabel Books
CREATE TABLE IF NOT EXISTS books (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    category_id INT(11) NOT NULL,
    judul_buku VARCHAR(150) NOT NULL,
    penulis VARCHAR(100) DEFAULT NULL,
    kondisi_buku ENUM('Baru', 'Seperti Baru', 'Baik', 'Cukup') NOT NULL,
    lokasi_kampus VARCHAR(100) NOT NULL,
    preferensi_tukar VARCHAR(255) NOT NULL,
    foto_buku VARCHAR(255) NOT NULL,
    status_buku ENUM('Tersedia', 'Sudah Ditukar') NOT NULL DEFAULT 'Tersedia',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_books_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_books_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Tabel Log Moderasi Admin (FR-57)
CREATE TABLE IF NOT EXISTS moderation_logs (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    admin_id INT(11) NOT NULL,
    book_title VARCHAR(150) NOT NULL,
    owner_name VARCHAR(100) NOT NULL,
    alasan TEXT NOT NULL,
    deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- View Katalog Publik (Sesuai PPT Slide 8 & SRS FR-20)
CREATE OR REPLACE VIEW v_katalog_tersedia AS
SELECT 
    b.id, 
    b.user_id,
    b.category_id,
    b.judul_buku, 
    b.penulis, 
    b.kondisi_buku, 
    b.lokasi_kampus,
    b.preferensi_tukar, 
    b.foto_buku,
    b.status_buku,
    b.created_at,
    c.nama_kategori, 
    u.nama_lengkap AS nama_pemilik, 
    u.program_studi AS prodi_pemilik,
    u.whatsapp
FROM books b
JOIN users u ON b.user_id = u.id
JOIN categories c ON b.category_id = c.id
WHERE b.status_buku = 'Tersedia' AND u.status_akun = 'Terverifikasi';

-- Data Awal Kategori
INSERT IGNORE INTO categories (id, nama_kategori, deskripsi) VALUES
(1, 'Sistem Informasi & TI', 'Buku pemrograman, basis data, jaringan, dan rekayasa perangkat lunak'),
(2, 'Matematika & Sains', 'Kalkulus, aljabar linear, statistika, dan fisika dasar'),
(3, 'Ekonomi & Manajemen', 'Pengantar akuntansi, manajemen keuangan, dan bisnis'),
(4, 'Hukum & Sosial', 'Pengantar hukum Indonesia, ilmu komunikasi, dan psikologi'),
(5, 'Novel & Literatur Populer', 'Fiksi, sastra, pengembangan diri, dan bacaan umum');

-- Akun Default (Password semua akun demo: password123)
-- Hash Bcrypt untuk 'password123'
INSERT IGNORE INTO users (id, nama_lengkap, npm, program_studi, email, whatsapp, password, foto_ktm, role, status_akun) VALUES
(1, 'Administrator TukarBuku', '00000000', 'Sistem Informasi', 'admin@tukarbukugundar.ac.id', '6281200000000', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 'Admin', 'Terverifikasi'),
(2, 'Rina Aulia', '10124101', 'Sistem Informasi', 'rina.aulia@student.gunadarma.ac.id', '6281234567890', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'demo_ktm_1.jpg', 'Member', 'Terverifikasi'),
(3, 'Dimas Pratama', '10124102', 'Ilmu Hukum', 'dimas.pratama@student.gunadarma.ac.id', '6281298765432', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'demo_ktm_2.jpg', 'Member', 'Pending'),
(4, 'Sari Wulandari', '10124103', 'Manajemen', 'sari.wulandari@student.gunadarma.ac.id', '6281347982204', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'demo_ktm_3.jpg', 'Member', 'Terverifikasi');


-- Data Contoh Buku Aktif (Agar katalog langsung terisi saat demonstrasi dosen)
INSERT IGNORE INTO books (id, user_id, category_id, judul_buku, penulis, kondisi_buku, lokasi_kampus, preferensi_tukar, foto_buku, status_buku) VALUES
(1, 2, 1, 'Dasar Pemrograman Web Dinamis Menggunakan PHP', 'Abdul Kadir', 'Seperti Baru', 'Perpustakaan Kampus D', 'Buku Basis Data atau Algoritma & Struktur Data', 'demo_buku_1.jpg', 'Tersedia'),
(2, 4, 2, 'Kalkulus Jilid 1 (Edisi Kesembilan)', 'Purcell & Varberg', 'Baik', 'Kantin Gedung 4 Kampus D', 'Buku Pengantar Akuntansi atau Statistika Dasar', 'demo_buku_2.jpg', 'Tersedia'),
(3, 2, 1, 'Rekayasa Perangkat Lunak Terstruktur', 'Rosa A.S & M. Shalahuddin', 'Baru', 'Lobby Gedung 2 Kampus E', 'Novel fiksi sains atau buku Manajemen Proyek TI', 'demo_buku_3.jpg', 'Tersedia'),
(4, 4, 3, 'Pengantar Manajemen & Bisnis Modern', 'T. Hani Handoko', 'Baik', 'Perpustakaan Kampus E', 'Buku Komunikasi Bisnis atau Ekonomi Mikro', 'demo_buku_4.jpg', 'Tersedia');
