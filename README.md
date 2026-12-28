# BLP FUTSAL — Sistem Informasi Booking Lapangan Futsal

**BLP FUTSAL** adalah aplikasi web pemesanan (booking) lapangan futsal berbasis **Laravel 12** dan **Tailwind CSS v4 (Vite)**. Aplikasi ini memudahkan pelanggan untuk mengecek ketersediaan jadwal secara online, melakukan pemesanan, pembayaran (mode sandbox maupun integrasi gateway/webhook), serta pengajuan pembatalan/refund. Untuk sisi internal, tersedia portal khusus **Petugas/Admin** dan **Manager** untuk mengelola lapangan, jadwal slot, verifikasi pembayaran, dan laporan.

---

## Fitur Utama

### 1. Pelanggan (Publik / Guest)
- **Beranda, Cara Booking, & Tentang Kami** — Informasi fasilitas lapangan, harga per jam, dan panduan pemesanan.
- **Pilih Jadwal & Booking** — Melihat ketersediaan slot per tanggal dan lapangan, lalu mengisi formulir pemesanan.
- **Cek Status Booking & Bukti** — Mencari detail pesanan berdasarkan `kodeBooking` dan mengunduh/melihat bukti booking.
- **Pengajuan Pembatalan / Refund** — Mengajukan pembatalan booking sesuai batas waktu kebijakan sistem.

### 2. Pembayaran (`[PAY]`)
- Memilih metode pembayaran (QRIS, Virtual Account, Tunai/Manual).
- Halaman instruksi pembayaran dan upload bukti transfer.
- Pengecekan status pembayaran secara real-time.
- Simulasi callback **Sandbox** dan endpoint **Webhook** (`/payment/webhook`, `/api/payment/webhook`).

### 3. Portal Petugas / Admin (`/admin`)
- **Dashboard Operasional** — Ringkasan aktivitas booking dan pembayaran.
- **Manajemen Lapangan & Jadwal Slot** — Tambah/ubah lapangan, generate slot otomatis per rentang tanggal, serta aktif/nonaktifkan slot.
- **Manajemen Booking** — Lihat detail, perbarui status, dan batalkan booking oleh admin.
- **Verifikasi Pembayaran** — Konfirmasi atau tolak pembayaran masuk.
- **Manajemen Pembatalan & Refund** — Setujui atau tolak pengajuan pembatalan pelanggan.
- **Riwayat & Pengaturan Sistem** — Log perubahan status, pengaturan kebijakan (DP, batas bayar, batas refund), dan eksekusi scheduler.

### 4. Portal Manager (`/manager`)
- **Overview (Read-Only)** — Ringkasan performa booking dan pendapatan.
- **Laporan & Ekspor CSV** — Lihat laporan transaksi dan unduh dalam format CSV (`/manager/laporan/export`).
- **Riwayat** — Rekam jejak aktivitas sistem.

---

## Kebutuhan Sistem

- **PHP** `>= 8.2` (beserta ekstensi standar Laravel: `mbstring`, `openssl`, `pdo_mysql`, `curl`, `fileinfo`, dll.)
- **Composer**
- **Node.js** & **npm**
- **MariaDB** atau **MySQL**

---

## Langkah-Langkah Instalasi & Menjalankan Secara Lokal

### 1. Clone / Buka Folder Project
```bash
cd "Web RPL"
```

### 2. Install Dependensi Backend & Frontend
```bash
composer install
npm install
```
> **Catatan Windows PowerShell:** Jika `npm` terblokir karena Execution Policy, gunakan `npm.cmd` (contoh: `npm.cmd install`).

### 3. Konfigurasi File Environment (`.env`)
Salin file `.env.example` menjadi `.env` (jika belum ada):
```bash
cp .env.example .env
```
Lalu sesuaikan konfigurasi database di file `.env`:
```env
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=blang_pulo_futsal
DB_USERNAME=root
DB_PASSWORD=
```
Pastikan database `blang_pulo_futsal` sudah dibuat di MariaDB/MySQL Anda.

### 4. Generate Application Key
```bash
php artisan key:generate
```

### 5. Jalankan Migrasi & Seeder Database
Perintah ini akan membuat tabel database beserta akun default, data lapangan utama, pengaturan sistem, dan jadwal slot 14 hari ke depan:
```bash
php artisan migrate --seed
```

### 6. Buat Symbolic Link Storage
Agar file bukti pembayaran dan aset publik dapat diakses:
```bash
php artisan storage:link
```

### 7. Jalankan Server Lokal
Jalankan server Laravel dan Vite di **dua terminal terpisah**:

**Terminal 1 (Backend Laravel):**
```bash
php artisan serve
```

**Terminal 2 (Frontend Vite):**
```bash
npm run dev
```
*(Gunakan `npm.cmd run dev` di Windows PowerShell jika diperlukan.)*

Buka browser dan akses: **http://127.0.0.1:8000**

---

## Akun Demo (Hasil Seeder)

Gunakan akun berikut untuk masuk ke portal internal melalui halaman **`/login`**:

| Role | Email | Password |
| :--- | :--- | :--- |
| **Petugas / Admin** | `petugas@blpfutsal.id` | `password123` |
| **Manager** | `manager@blpfutsal.id` | `password123` |

> Segera ganti password akun default jika aplikasi akan digunakan di lingkungan produksi.

---

## Daftar URL Penting

| Halaman | URL | Akses |
| :--- | :--- | :--- |
| Beranda | `/` | Publik |
| Cara Booking | `/cara-booking` | Publik |
| Tentang Kami | `/tentang-kami` | Publik |
| Pilih Jadwal & Booking | `/booking` | Publik |
| Cek Status Booking | `/status-booking` | Publik |
| Login Portal Internal | `/login` | Publik |
| Dashboard Petugas/Admin | `/admin` | Role `petugas` |
| Dashboard Manager | `/manager` | Role `manager` |

---

## Perintah Berguna Lainnya

- **Build aset frontend untuk produksi:**
  ```bash
  npm run build
  ```
- **Menjalankan pengujian (PHPUnit):**
  ```bash
  php artisan test
  ```
- **Reset database & isi ulang data awal:**
  ```bash
  php artisan migrate:fresh --seed
  ```

---

## Struktur Direktori Utama

- `app/Http/Controllers/` — Logika controller publik, pembayaran, webhook, `Admin/`, dan `Manager/`
- `app/Models/` — Model Eloquent (`Booking`, `DetailBooking`, `JadwalSlot`, `Lapangan`, `Pembayaran`, `PembatalanRefund`, `PengaturanSistem`, dll.)
- `database/migrations/` — Skema tabel database
- `database/seeders/` — Data awal aplikasi (`DatabaseSeeder.php`)
- `resources/views/` — Template Blade (`customer/`, `payment/`, `admin/`, `manager/`, `auth/`, `layouts/`)
- `routes/web.php` — Definisi seluruh route aplikasi
