# MyLaundry Management System

Aplikasi web manajemen operasional usaha laundry berbasis **PHP Native 8+**, **MySQL (PDO)**, **Bootstrap 5**, **Chart.js**, **HTML5**, **CSS3**, dan **JavaScript**. Dirancang dengan konsep modular (non-MVC), tema gelap yang konsisten, responsif, aman, serta siap dijalankan pada **XAMPP** maupun hosting **cPanel**.

---

## Fitur Utama

- **Autentikasi & Role** (tanpa setup, akun dibuat otomatis saat login pertama):
  - `admin` / `admin123` — role **admin**, akses penuh ke semua fitur.
  - `kasir` / `kasir123` — role **kasir**, akses operasional (Dashboard, Pelanggan tanpa hapus, Transaksi, Pembayaran), tidak dapat membuka Laporan dan tidak dapat menghapus pelanggan (dibatasi di menu, tombol, dan sisi server).
  - Login menggunakan `password_hash()` dan `password_verify()`, regenerasi session ID, CSRF protection, serta proteksi seluruh halaman.
  - Segera ganti password bawaan pada lingkungan produksi.
- **Tema Gelap Konsisten**:
  - Seragam di seluruh halaman (login, dashboard, pelanggan, transaksi, pembayaran, laporan), sementara mode cetak (`@media print`) otomatis menggunakan latar putih agar rapi dan hemat tinta.
- **Dashboard Dinamis**:
  - 5 kartu statistik real-time (Total Pelanggan, Total Transaksi, Total Pendapatan, Sedang Diproses, Laundry Selesai).
  - Grafik Transaksi Bulanan & Grafik Pendapatan Bulanan (Chart.js) dengan filter tahun.
  - Tabel transaksi terbaru dengan badge warna status laundry dan status pembayaran.
- **Data Pelanggan (CRUD)**:
  - Kode pelanggan otomatis (`PLG-0001`), tambah, edit, hapus dengan modal konfirmasi (khusus admin), pencarian, dan reset form.
- **Transaksi Laundry**:
  - Kode transaksi otomatis & unik (`TRX-YYYYMMDD-0001`).
  - Pilihan layanan (*Cuci Kering, Cuci Setrika, Setrika, Bed Cover, Express*).
  - Total harga otomatis (`Berat × Harga per Kg`) di client & server.
  - Status laundry (*Proses, Dicuci, Siap Diambil, Selesai*) dengan penguncian nominal untuk transaksi yang sudah lunas.
- **Pembayaran**:
  - Kembalian otomatis (`Uang Pembayaran − Total Tagihan`) dan validasi pembayaran kurang.
  - Maksimal 1 pembayaran per transaksi (`FOR UPDATE` + `UNIQUE KEY`).
  - Riwayat pembayaran, status *Lunas / Belum Lunas*, dan cetak struk.
- **Laporan & Cetak (Khusus Admin)**:
  - **Laporan Transaksi** (filter rentang tanggal, jenis laundry, status) + cetak.
  - **Laporan Bulanan** (filter bulan & tahun, rekap transaksi, pelanggan unik, pendapatan, selesai, dalam proses) + cetak.

---

## Struktur Folder

```text
MyLaundry-Web/
├── actions/
│   ├── pelanggan.php
│   ├── pembayaran.php
│   └── transaksi.php
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── images/
│   │   └── logo.svg
│   └── js/
│       └── script.js
├── config/
│   ├── app.php
│   └── database.php
├── database/
│   └── db_mylaundry.sql
├── includes/
│   ├── auth_footer.php
│   ├── footer.php
│   ├── header.php
│   ├── navbar.php
│   └── sidebar.php
├── pages/
│   ├── dashboard.php
│   ├── laporan/
│   │   ├── bulanan.php
│   │   └── transaksi.php
│   ├── pelanggan/
│   │   └── index.php
│   ├── pembayaran/
│   │   └── index.php
│   └── transaksi/
│       └── index.php
├── index.php
├── login.php
├── logout.php
└── README.md
```

---

## Persyaratan Sistem

- PHP **8.0 atau lebih baru** dengan ekstensi `PDO` dan `pdo_mysql` aktif.
- MySQL **5.7+** atau MariaDB **10.3+**.
- Web Server: Apache (XAMPP / cPanel) atau PHP built-in server untuk pengujian lokal.

---

## Panduan Instalasi (XAMPP)

1. **Salin Folder Proyek**
   Letakkan folder proyek di `htdocs` XAMPP, misalnya:
   ```text
   C:\xampp\htdocs\php\MyLaundry-Web\
   ```

2. **Jalankan Apache & MySQL**
   Buka **XAMPP Control Panel**, lalu klik **Start** pada **Apache** dan **MySQL**.

3. **Impor Database MySQL**
   - Buka `http://localhost/phpmyadmin`.
   - Klik tab **Import**, pilih file `database/db_mylaundry.sql`, lalu klik **Import / Go**.

4. **Konfigurasi Koneksi Database (Opsional)**
   Pengaturan default pada `config/database.php` sudah sesuai dengan XAMPP (`host: 127.0.0.1`, `database: db_mylaundry`, `user: root`, `password: ""`).
   Jika berbeda (misalnya di hosting cPanel), ubah konstanta di `config/database.php` atau set environment variable:
   - `MYLAUNDRY_DB_HOST`
   - `MYLAUNDRY_DB_PORT`
   - `MYLAUNDRY_DB_NAME`
   - `MYLAUNDRY_DB_USER`
   - `MYLAUNDRY_DB_PASS`

5. **Buka Aplikasi & Login**
   - Buka `http://localhost/php/MyLaundry-Web/` di browser.
   - Tanpa setup, akun bawaan sudah tersedia:
     - **Admin**: `admin` / `admin123`
     - **Kasir**: `kasir` / `kasir123`
   - Jika memakai database lama sebelum fitur role, aplikasi otomatis memperbarui kolom `users.role` dan menambahkan kedua akun saat halaman login dibuka (username yang sudah ada tidak ditimpa).

---

## Panduan Deploy ke cPanel

1. Kompres seluruh file proyek menjadi `.zip`, lalu unggah dan ekstrak ke `public_html/` (atau subdomain pilihan Anda) melalui **File Manager**.
2. Buat database MySQL dan user database melalui menu **MySQL Databases** di cPanel, lalu berikan **ALL PRIVILEGES** ke user tersebut.
3. Buka **phpMyAdmin**, pilih database yang baru dibuat, lalu impor tabel dari `database/db_mylaundry.sql` (hapus baris `CREATE DATABASE` dan `USE` jika nama database di cPanel menggunakan prefix akun).
4. Sesuaikan `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASS` pada `config/database.php`.
5. Kunjungi domain Anda dan login dengan akun bawaan (`admin` / `admin123`, `kasir` / `kasir123`), lalu segera ganti password.

---

## Keamanan yang Diterapkan

- **PDO Prepared Statements** (`ATTR_EMULATE_PREPARES => false`) untuk mencegah SQL Injection.
- **CSRF Token Validation** pada seluruh form `POST` termasuk login, CRUD, dan logout.
- **XSS Prevention** dengan sanitasi output `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **Password Hashing** menggunakan `password_hash()` dan `password_verify()`.
- **Role-Based Access Control** (`requireRole(['admin'])` dan pengecekan `isAdmin()` di sisi UI & server).
- **Session Hardening** (`HttpOnly`, `SameSite=Lax`, `use_strict_mode=1`, `session_regenerate_id(true)` saat login).
- **Relasi Database Strict** dengan `FOREIGN KEY`, `ON DELETE RESTRICT`, dan `UNIQUE KEY` pada `pembayaran.id_transaksi`.
