# LapangIn — Smart Sports Venue Booking & Management Platform

LapangIn adalah aplikasi web **SaaS reservasi dan manajemen venue olahraga multi-role** berbasis **Laravel 13** dan **Tailwind CSS v4** untuk wilayah DKI Jakarta. Aplikasi ini mendukung pemesanan lapangan (_Futsal, Badminton, Mini Soccer, dan Padel_) dengan mekanisme penguncian slot anti _double-booking_, pembayaran QRIS & Transfer Bank, e-tiket berbasis QR Code, serta dasbor operasional terpisah untuk **Penyewa (Customer)**, **Operator/Kasir**, **Owner**, dan **Super Admin**.

---

## Tech Stack

- **Backend:** PHP `^8.3`, Laravel Framework `^13.17`, `barryvdh/laravel-dompdf` `^3.1`
- **Frontend:** Blade Templates, Tailwind CSS `^4.0` (`@tailwindcss/vite`), Alpine.js `^3.17.5`, Vite `^8.0`
- **Tipografi & Tema:** Teko (headline), Nunito Sans & Plus Jakarta Sans (body), Poppins (heading PDF corporate); palet Royal Navy (`#0f2444`), Stadium Gold (`#f8b710`), Action Orange (`#f37920`), serta Corporate Green (`#087B50`)
- **Database:** SQLite (default `.env.example`) atau MySQL/MariaDB
- **Testing & Code Style:** PHPUnit `^12.5.12`, Laravel Pint `^1.27`

---

## Fitur Utama per Role

### 1. Publik / Guest

- **Beranda & Quick Slot Finder** (`/`, `/api/quick-slots`): Pencarian cepat ketersediaan slot berdasarkan kategori olahraga, wilayah, dan tanggal.
- **Katalog & Detail Lapangan** (`/lapangan`, `/lapangan/{slug}`, `/api/lapangan/{slug}/slots`): Filter cabang olahraga, wilayah, pencarian, serta pengecekan jadwal per jam (_Reguler_ vs _Prime Time_).
- **Halaman Informasi:** `/tentang` dan `/kontak`.

### 2. Penyewa (Customer)

- **Dashboard Penyewa** (`/dashboard`): Ringkasan statistik booking dan tab **Mendatang**, **Riwayat** (otomatis memindahkan booking yang tanggal mainnya sudah lewat), serta **Dibatalkan**.
- **Cari Lapangan Internal** (`/dashboard/cari-lapangan`): Pencarian lapangan langsung di dalam shell dashboard penyewa.
- **Alur Booking & Pembayaran** (`/booking/{slug}`, `/booking/konfirmasi`, `/booking/sukses`):
    - Penguncian slot sementara selama **10 menit** (`slot_lock_duration_minutes`).
    - Pilihan skema **Full Payment** atau **DP** dengan metode **QRIS** dan **Manual Transfer (BCA)** beserta unggah bukti pembayaran.
- **E-Tiket & QR Code** (`/dashboard/booking/{id}`): Menampilkan kode booking, token check-in, dan **QR Code SVG** yang dibuat langsung di sisi klien (`resources/js/qrcode.js`).

### 3. Operator / Kasir Venue

- **Dashboard Operasional** (`/operator/dashboard`): KPI transaksi hari ini, antrean verifikasi, dan tingkat okupansi per lapangan.
- **Kelola Jadwal & Blokir Slot** (`/operator/jadwal`): Grid jadwal harian lintas lapangan serta fitur blokir/buka blokir slot untuk maintenance.
- **Daftar Booking & Validasi Check-In** (`/operator/booking`):
    - Konfirmasi, tolak, atau batalkan booking; pelunasan _on-site_ (`Cash`, `QRIS`, `Manual Transfer`); modal detail transaksi; serta aksi ringkas dropdown (`⋮`).
    - **Validasi Check-In** (`/operator/booking/checkin`): Verifikasi via `checkin_token` / kode booking, dibuka mulai **1 jam sebelum jam mulai hingga jam selesai bermain** untuk booking yang sudah lunas.
- **Laporan & Ekspor** (`/operator/laporan`, `/operator/booking/export`, `/operator/laporan/export`): Ekspor **CSV** dan **PDF** (format tabel corporate ber-kop surat LapangIn).

### 4. Owner / Pemilik Venue

- **Dashboard Bisnis Multi-Venue** (`/owner/dashboard`): Ringkasan omzet, kas masuk riil, piutang, serta performa tiap venue milik owner.
- **Laporan Keuangan & Monitoring Booking** (`/owner/laporan`, `/owner/booking`): Filter periode (_harian, mingguan, bulanan, kustom tanggal_) dan filter venue, lengkap dengan dropdown **Ekspor CSV & PDF**.
- **Kelola Lapangan & Pengaturan Jam Operasional** (`/owner/lapangan`):
    - Tambah lapangan, edit data lapangan, serta toggle status **Aktif / Maintenance**.
    - Pengaturan **Jam Buka**, **Jam Tutup**, **Mulai Jam Prime**, **Selesai Jam Prime**, serta **Tarif Jam Normal & Jam Prime** langsung dari modal form.

### 5. Super Admin

- **Dashboard Platform** (`/admin/dashboard`): KPI global, daftar user terbaru, serta **Venue Overview (Top 5 GMV tertinggi)**.
- **Laporan Keuangan Global** (`/admin/laporan`, `/admin/laporan/export`): Monitoring transaksi lintas venue beserta ekspor **CSV & PDF**.
- **Kelola Venue** (`/admin/venues`): Daftar venue dengan fitur **pencarian** (nama, kota, alamat, telepon, owner), **pagination**, dan edit konfigurasi operasional venue.
- **Kelola User** (`/admin/users`): Pencarian, filter role, ubah role/penugasan venue operator, dan toggle status akun.

---

## Optimasi Performa & Arsitektur

- **Lazy Loading Gambar:** Komponen Blade `<x-lazy-image>` (`resources/views/components/lazy-image.blade.php`) dengan `loading="lazy"`, `decoding="async"`, fallback gambar lokal, serta pengecualian LCP (`fetchpriority="high"`) untuk logo navbar, hero utama, dan 3 kartu teratas.
- **Code Splitting QR Generator:** `resources/js/qrcode.js` dimuat via _dynamic import_ di `resources/js/app.js` agar hanya diunduh oleh halaman e-tiket.
- **Proteksi N+1 Query:** `Model::preventLazyLoading(! app()->isProduction())` aktif di `AppServiceProvider`, didukung _eager loading_ (`with()`) dan agregasi terkelompok (`groupBy`) pada dashboard Operator, Owner, dan Admin.
- **Ekspor Terpusat:** `App\Services\ReportExportService` menangani ekspor CSV (UTF-8 BOM) dan PDF corporate A4 Portrait (`resources/views/exports/report-table-pdf.blade.php`) dengan font lokal **Poppins** (`resources/fonts/`).

---

## Instalasi & Menjalankan Secara Lokal

1. **Install dependency PHP & Node.js:**

    ```bash
    composer install
    npm install
    ```

2. **Konfigurasi environment & key:**

    ```bash
    cp .env.example .env
    php artisan key:generate
    ```

3. **Migrasi & seed database (tersedia 50+ lapangan dan akun demo):**

    ```bash
    php artisan migrate --seed
    php artisan storage:link
    ```

4. **Build aset frontend & jalankan server:**
    ```bash
    npm run build
    php artisan serve
    ```
    Atau gunakan mode pengembangan bersamaan:
    ```bash
    composer run dev
    ```

---

## Akun Demo (Hasil Seeder)

Seluruh akun bawaan dari `DatabaseSeeder` menggunakan password default **`password`** (login melalui `/login`):

| Role                 | Email                                                                  | Cakupan                       |
| :------------------- | :--------------------------------------------------------------------- | :---------------------------- |
| **Super Admin**      | `admin@lapangin.id`                                                    | Seluruh platform              |
| **Owner**            | `owner.a@lapangin.id`, `owner.b@lapangin.id`                           | Venue milik masing-masing     |
| **Operator / Kasir** | `operator.a@lapangin.id`, `operator.b@lapangin.id`, `budi@lapangin.id` | Venue penugasan masing-masing |

_(Catatan: `FiftyCourtsSeeder` juga membuat akun operator otomatis per venue dengan pola `operator.<slug-venue>@lapangin.id` dan beberapa akun customer demo.)_

---

## Pengujian & Code Formatting

Jalankan test suite PHPUnit:

```bash
php artisan test
```

Format kode PHP dengan Laravel Pint:

```bash
vendor/bin/pint --dirty --format agent
```
