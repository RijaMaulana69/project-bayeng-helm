# Bayeng Putra Helm — E-Commerce Store Pickup

Aplikasi web e-commerce untuk toko **Bayeng Putra Helm** (Jl. RE Martadinata No. 49, Kuningan, Jawa Barat) dengan konsep **Click & Collect (Pesan Online, Coba & Ambil di Toko)**. Pelanggan dapat melihat stok varian warna/ukuran secara langsung, memesan online untuk mengunci stok dengan kode pickup unik, berkomunikasi dengan kasir melalui live chat, serta mengambil dan mencoba ukuran helm di gerai.

- **URL Aplikasi Aktif:** https://bayenghelm.my.id/
- **Repository Git:** https://github.com/RijaMaulana69/project-bayeng-helm

---

## Fitur Utama

### 1. Storefront Pelanggan
- **Katalog & Pencarian Reaktif (Livewire):** Pencarian instan, filter merk, kategori, ukuran, warna, rentang harga, serta sorting tanpa reload halaman.
- **Detail Varian & Stok Real-Time:** Pengecekan stok aktif tiap kombinasi warna dan ukuran.
- **Keranjang & Checkout Store Pickup:** Mendukung metode *Bayar di Toko*, *Transfer BCA*, atau *QRIS*, lengkap dengan penerbitan `no_pesanan` dan `kode_pickup` (misal `PKP-A1B2C3`).
- **Pelacakan Pesanan & Upload Bukti:** Riwayat transaksi, unggah bukti transfer dengan validasi biner MIME, dan pembatalan pesanan dengan pengembalian stok otomatis.
- **Live Chat Toko:** Widget percakapan langsung dengan kasir gerai (tersedia untuk tamu maupun pelanggan login, dengan penggabungan otomatis riwayat chat tamu saat login).

### 2. Panel Operasional Kasir (`role:karyawan`)
- **Dashboard Kasir:** Ringkasan pesanan siap diambil, antrean verifikasi bukti bayar, serta stok menipis.
- **Validasi Kode Pickup & Serah Terima:** Verifikasi cepat kode pickup sebelum penyerahan barang di kasir.
- **Manajemen Pesanan & Riwayat Kasir:** Pembaruan status pesanan dan rekap transaksi harian/bulanan.
- **Stok Rak & Chat Pembeli:** Penambahan stok rak harian serta panel balas pesan pelanggan dengan template balasan cepat.

### 3. Panel Pemilik Toko (`role:owner`)
- **Dashboard Analitik Bisnis:** Nilai modal stok, pesanan berjalan, omzet, estimasi laba kotor, margin, dan grafik penjualan interaktif.
- **Produk, HPP & Barang Masuk:** Manajemen katalog helm, varian, harga modal (HPP), serta log barang masuk.
- **Laporan Penjualan & Ekspor:** Filter laporan harian/bulanan/tahunan serta pratinjau laporan dan ekspor **PDF**.
- **Manajemen Karyawan, Audit Log & Pengaturan Toko:** Pengelolaan akun staf, pemantauan `activity_logs` (termasuk IP address & user agent), dan pengaturan profil gerai.

---

## Teknologi yang Digunakan

- **Backend:** PHP 8.3+ (Server produksi: PHP 8.4), Laravel 13
- **Frontend & Interaktivitas:** Blade Template Engine, Livewire 4, Alpine.js, Tailwind CSS v4, Chart.js, Font Awesome 6
- **Database:** MySQL 8.0 / MariaDB
- **Ekspor Dokumen:** `mpdf/mpdf` (PDF multi-seksi dengan pratinjau responsif & nomor halaman otomatis)
- **Build Tool & Hosting:** Vite, LiteSpeed Web Server dengan HTTPS (Let's Encrypt)

---

## Panduan Instalasi & Menjalankan Secara Lokal

### Kebutuhan Sistem
- PHP >= 8.3 (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `gd`, `fileinfo`, `xml`)
- Composer
- Node.js & npm
- MySQL / MariaDB (misal Laragon atau XAMPP)

### Langkah Pemasangan
1. **Clone repositori:**
   ```bash
   git clone https://github.com/RijaMaulana69/project-bayeng-helm.git
   cd project-bayeng-helm
   ```
2. **Install dependensi PHP dan frontend:**
   ```bash
   composer install
   npm install
   ```
3. **Siapkan environment file:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. **Import database:**
   Buat database `project_bayeng_helm` di MySQL/phpMyAdmin, lalu import berkas `project_bayeng_helm.sql`.
5. **Build aset frontend (Vite / Tailwind CSS v4):**
   ```bash
   npm run build
   ```
   > Folder `public/build` di-ignore oleh Git (`.gitignore`). Setiap kali melakukan pembaruan UI di hosting, jalankan `npm run build` di lokal lalu unggah folder `public/build` terbaru ke server.
6. **Jalankan aplikasi:**
   ```bash
   php artisan serve
   ```
   Atau akses melalui virtual host Laragon (`http://localhost/project_bayeng_helm/public`).

---

## Konfigurasi Environment Variable (Tanpa Nilai Rahasia)

Semua nilai sensitif disimpan di berkas `.env` yang dikecualikan dari Git melalui `.gitignore`.

| Variabel | Contoh Lokal | Nilai Produksi (`bayenghelm.my.id`) | Keterangan |
| :--- | :--- | :--- | :--- |
| `APP_ENV` | `local` | `production` | Mengaktifkan `URL::forceScheme('https')` |
| `APP_DEBUG` | `true` | `false` | Menyembunyikan detail stack trace di produksi |
| `APP_URL` | `http://localhost/project_bayeng_helm/public` | `https://bayenghelm.my.id` | Base URL aplikasi & asset |
| `APP_LOCALE` | `id` | `id` | Format bulan/hari bahasa Indonesia |
| `APP_TIMEZONE` | `Asia/Jakarta` | `Asia/Jakarta` | Zona waktu WIB transaksi & laporan |
| `DB_CONNECTION` | `mysql` | `mysql` | Driver database |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` | Diisi sesuai hosting | Host & port MySQL |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | `project_bayeng_helm` / `root` / *(kosong)* | Diisi kredensial rahasia hosting | Jangan pernah commit ke repo |
| `SESSION_DRIVER` | `file` | `file` / `database` | Penyimpanan sesi |
| `SESSION_SECURE_COOKIE` | `false` | `true` | Memaksa cookie dikirim hanya lewat HTTPS |
| `SESSION_HTTP_ONLY` | `true` | `true` | Mencegah akses cookie oleh JavaScript |
| `SESSION_SAME_SITE` | `lax` | `lax` | Mitigasi CSRF lintas situs |

---

## Ringkasan Keamanan & Hasil Self-Testing

### Kontrol Keamanan yang Diterapkan
- **Password Hashing & Policy:** Password disimpan dengan Bcrypt (cost factor 12 via cast `'hashed'`); registrasi mewajibkan minimal 8 karakter kombinasi huruf besar, huruf kecil, dan angka.
- **Multi-Guard & RBAC:** Memisahkan sesi `pelanggan` dan `web` (`owner` / `karyawan`) via middleware `CheckRole` serta otorisasi ulang di method Livewire (`authorizeKaryawan()`).
- **Anti-IDOR:** Validasi kepemilikan `id_pelanggan` pada detail pesanan, upload bukti bayar, pembatalan, dan manipulasi keranjang (mengembalikan HTTP `403 Forbidden`).
- **Rate Limiting:** Pembatasan percobaan login (maksimal 5 kali per 60 detik per akun + IP) dan anti-spam chat tamu di `CustomerChatWidget` (maksimal 10 pesan per 60 detik).
- **SQL Injection, XSS & CSRF:** Seluruh query memakai Eloquent ORM / prepared statements, output di-escape dengan Blade `{{ ... }}` serta `Js::from(...)` pada skrip inline, dan form dilindungi token `@csrf`.
- **Upload File Hardening:** Bukti bayar divalidasi ekstensi, ukuran maks 2 MB, pemeriksaan MIME biner via `finfo`, penamaan ulang acak (`bin2hex`), serta `.htaccess` pada direktori upload untuk menonaktifkan eksekusi script (`.php`, `.phtml`, `.phar`, dll.) dan directory listing.
- **HTTP Security Headers & Audit Trail:** Middleware global `SecurityHeaders` menyuntikkan `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `X-XSS-Protection: 1; mode=block`, `Referrer-Policy: strict-origin-when-cross-origin`, dan `Permissions-Policy`. Aktivitas login, transaksi, dan perubahan data dicatat pada `activity_logs`.

### Ringkasan Skenario Self-Testing
Pengujian dilakukan menggunakan PHPUnit (`tests/Feature/SecurityTest.php`, `tests/Feature/AdminProdukTest.php`), `composer audit`, `curl -I`, serta pengujian input manual:
1. **SQL Injection & XSS:** Payload `' OR '1'='1` dan `<script>alert('XSS')</script>` pada form login, katalog, dan chat diperlakukan sebagai teks biasa / ter-encode HTML.
2. **IDOR & Broken Access Control:** Akses pesanan pelanggan lain dan akses akun `karyawan` ke route `owner` (`/admin/user`, `/admin/laporan-penjualan`, `/admin/activity-log`, `/admin/produk`) maupun sebaliknya mengembalikan `403 Forbidden`.
3. **Auth & Rate Limiting:** Password lemah pada registrasi ditolak; percobaan login gagal ke-6 diblokir sementara; spam pesan chat tamu melebihi batas diblokir oleh `RateLimiter`. Temuan lanjutan yang diperbaiki sebelum update produksi meliputi penambahan `RateLimiter` di chat tamu, batas panjang password login admin (`max:64`), keunikan nomor telepon registrasi/profil, serta hardening `.htaccess` di subfolder upload.
4. **Upload File Berbahaya:** File skrip PHP yang disamarkan berekstensi ganda (`.php.jpg`) ditolak validasi dan tidak tersimpan ke server.
5. **HTTPS, Cookie & Dependency Audit:** Diverifikasi melalui `curl -I https://bayenghelm.my.id/` (header keamanan aktif + flag `secure; httponly; samesite=lax`) dan `composer audit`.

---

## Penggunaan AI Agent

- **Alat AI yang Digunakan:** Antigravity Agent
- **Bagian Pekerjaan yang Dibantu:**
  - Perancangan arsitektur Multi-Guard (`pelanggan` & `web`) dan otorisasi RBAC (`CheckRole`).
  - Refactoring UI storefront, panel kasir, dashboard bisnis, serta laporan penjualan PDF agar responsif dan rapi.
  - Implementasi middleware `SecurityHeaders`, validasi upload `finfo`, `RateLimiter` login/chat, dan penulisan test otomatis (`SecurityTest.php`, `AdminProdukTest.php`).
- **Contoh Prompt Utama:**
  - *"Buat implementasi sistem autentikasi Multi-Guard di Laravel untuk toko helm, pisahkan login pelanggan dan admin, serta pasang proteksi RBAC agar staf kasir tidak dapat mengakses HPP atau menghapus produk."*
  - *"Evaluasi alur, logika, dan keamanan aplikasi sebelum update ke hostingan serta susun pengujian PHPUnit untuk IDOR, rate limiting, dan upload file."*
- **Peninjauan & Verifikasi Mandiri:** Setiap kode yang dihasilkan ditinjau ulang secara langsung pada controller, model, middleware, serta file `.htaccess`, lalu diverifikasi memakai `php artisan test`, `composer audit`, dan pengujian manual di browser serta `curl -I`.

---

## Akun Demo Pengujian (Untuk Evaluasi)

> Catatan: Akun demo di bawah ini disediakan khusus untuk kebutuhan pengujian dosen/evaluator dan **wajib diganti password-nya** setelah periode evaluasi selesai.

| Peran | Username / Email | Password | Akses Utama |
| :--- | :--- | :--- | :--- |
| **Owner** | `owner` | `owner123` | Dashboard analitik, pratinjau & ekspor laporan PDF, produk & HPP, audit log, kelola karyawan. |
| **Karyawan** | `karyawan` | `karyawan123` | Validasi kode pickup, kelola pesanan, panel chat pembeli, restok rak. |
| **Pelanggan** | `budi@gmail.com` | `Password123` | Belanja katalog, checkout ambil di toko, e-tiket pickup, upload bukti & riwayat pesanan. |
