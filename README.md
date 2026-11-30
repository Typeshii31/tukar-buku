# TukarBuku — Aplikasi Web Pertukaran Buku Bekas Antar-Mahasiswa

Dibangun sesuai dokumen **SRS TukarBuku v0.1**, rancangan arsitektur data 3NF, serta desain antarmuka Figma (*Teal & Tangerine Pulse*).

## Spesifikasi Teknis (Sesuai SRS Bagian 2.4 & 5.2)
- **Frontend:** HTML5, CSS3, Bootstrap 5.3, Vanilla JavaScript (validasi ukuran/format foto & pratinjau langsung).
- **Backend:** PHP 8 Native dengan ekstensi **PDO Prepared Statements** & Session-based RBAC (`Guest`, `Member`, `Admin`).
- **Database:** MySQL / MariaDB (XAMPP) lengkap dengan relasi Foreign Key dan View `v_katalog_tersedia`.

## Cara Menjalankan di XAMPP (Localhost)
1. Salin folder `tukar_buku` ke dalam direktori `C:\xampp\htdocs\`.
2. Jalankan layanan **Apache** dan **MySQL** pada XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, lalu impor berkas `database_tukar_buku.sql`.
4. Akses aplikasi melalui browser di `http://localhost/tukar_buku/`.

## Akun Bawaan untuk Pengujian
- **Administrator:** `admin@tukarbukugundar.ac.id` | Kata sandi: `password123`
- **Mahasiswa Terverifikasi:** `rina.aulia@student.gunadarma.ac.id` | Kata sandi: `password123`
- **Mahasiswa Pending:** `dimas.pratama@student.gunadarma.ac.id` | Kata sandi: `password123`
