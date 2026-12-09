# MyLaundry — Sistem Manajemen Laundry (Web)

Identitas Mahasiswa

- **Nama** : Riki Ramadhan
- **NIM** : 231011400777
- **Proyek** : Aplikasi MyLaundry-Web

---

## Fitur Utama

### 1. Login & Autentikasi
- Login menggunakan username & password dengan Laravel Bcrypt hashing dan proteksi CSRF.
- Opsi tampilkan/sembunyikan password, validasi input, dan konfirmasi logout.
- Proteksi halaman dengan middleware `auth` dan pembatasan hak akses menggunakan middleware `role:admin`.

### 2. Dashboard
- Ringkasan data aktual dari MySQL: Total Pelanggan, Total Transaksi, Total Pendapatan, Sedang Diproses (`Proses`/`Dicuci`/`Disetrika`), Selesai, dan Sudah Diambil.
- Daftar tarif layanan aktif, tombol Akses Cepat, dan tabel Transaksi Terbaru.

### 3. Data Pelanggan (CRUD)
- ID otomatis (`PLG-001`, `PLG-002`, ...), tambah, edit, detail + riwayat transaksi, hapus (khusus Admin; dicegah jika masih memiliki transaksi).
- Pencarian real-time & server-side, sorting kolom, serta tombol Chat WhatsApp (`wa.me`).

### 4. Master Layanan (CRUD)
- ID otomatis (`LYN-001`, `LYN-002`, ...), manajemen nama layanan, harga/Kg, estimasi pengerjaan (hari), deskripsi, dan status aktif/nonaktif (dikelola Admin; Kasir melihat daftar tarif secara read-only).

### 5. Transaksi Laundry & Status
- ID otomatis (`TRX-YYYYMMDD-001`), pilih pelanggan & layanan (harga default dan perkiraan tanggal selesai otomatis terisi).
- Perhitungan total harga otomatis di browser dan **dihitung ulang di backend Laravel** (`berat × harga_per_kg`).
- 5 status laundry (`Proses`, `Dicuci`, `Disetrika`, `Selesai`, `Sudah Diambil`) dengan pewarnaan baris, ubah status langsung, filter status, pencarian, cetak nota, serta kirim nota/notifikasi via WhatsApp (`wa.me`).

### 6. Pembayaran & Cetak Struk
- ID otomatis (`PAY-YYYYMMDD-001`), memilih transaksi belum bayar dengan auto-fill detail tagihan.
- Perhitungan kembalian real-time, validasi uang tidak boleh kurang dari tagihan, pencegahan bayar ganda menggunakan `DB::transaction`, dan pembaruan status transaksi otomatis ke `Selesai`.
- Riwayat pembayaran dan cetak struk thermal.

### 7. Laporan & Export PDF (Khusus Admin)
- 4 jenis laporan: Laporan Semua Transaksi (filter tanggal & status), Laporan Pendapatan per Bulan (filter bulan & tahun), Laporan Pembayaran (filter tanggal), dan Laporan Data Pelanggan.
- Preview tabel langsung, Cetak Laporan (`@media print`), dan **Export PDF** menggunakan DomPDF.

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

## Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USER {
        int id PK
        varchar username UK
        varchar password
        varchar nama_lengkap
        enum role
        timestamp created_at
        timestamp updated_at
    }

    PELANGGAN {
        varchar id_pelanggan PK
        varchar nama
        varchar no_hp
        text alamat
        timestamp created_at
        timestamp updated_at
    }

    LAYANAN {
        varchar id_layanan PK
        varchar nama_layanan UK
        decimal harga_per_kg
        tinyint estimasi_hari
        text deskripsi
        boolean aktif
        timestamp created_at
        timestamp updated_at
    }

    TRANSAKSI {
        varchar id_transaksi PK
        varchar id_pelanggan FK
        varchar id_layanan FK
        varchar jenis_laundry
        decimal berat
        decimal harga_per_kg
        decimal total_harga
        date tgl_masuk
        date tgl_selesai
        enum status
        text catatan
        timestamp created_at
        timestamp updated_at
    }

    PEMBAYARAN {
        varchar id_pembayaran PK
        varchar id_transaksi FK "UK"
        decimal total_bayar
        decimal uang_bayar
        decimal kembalian
        timestamp tgl_bayar
        enum status_bayar
        timestamp updated_at
    }

    PELANGGAN ||--o{ TRANSAKSI : "melakukan"
    LAYANAN |o--o{ TRANSAKSI : "digunakan pada"
    TRANSAKSI ||--o| PEMBAYARAN : "memiliki"
```
## Database Schema

```text
user        → id, username, password (Bcrypt), nama_lengkap, role
pelanggan   → id_pelanggan (PLG-001), nama, no_hp, alamat
layanan     → id_layanan (LYN-001), nama_layanan, harga_per_kg, estimasi_hari, deskripsi, aktif
transaksi   → id_transaksi (TRX-YYYYMMDD-001), id_pelanggan (FK), id_layanan (FK),
              jenis_laundry, berat, harga_per_kg, total_harga,
              tgl_masuk, tgl_selesai, status, catatan
pembayaran  → id_pembayaran (PAY-YYYYMMDD-001), id_transaksi (FK, UNIQUE),
              total_bayar, uang_bayar, kembalian, tgl_bayar, status_bayar


```
## Akun Login & Hak Akses

| Username | Password | Role | Hak Akses |
|---|---|---|---|
| `admin` | `admin123` | Admin | Akses penuh: Dashboard, Pelanggan (CRUD + Hapus), Master Layanan (CRUD), Transaksi (CRUD + Hapus), Pembayaran & Struk, Laporan & Export PDF |
| `kasir` | `kasir123` | Kasir | Operasional harian: Dashboard, Pelanggan (Lihat/Tambah/Edit), Daftar Layanan (Read-only), Transaksi (Lihat/Tambah/Edit/Ubah Status/Nota), Pembayaran & Struk |

---

## Author

Riki Ramadhan 
(MyLaundry Web — 2026)
=======

