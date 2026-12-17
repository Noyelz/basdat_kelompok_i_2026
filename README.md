# Portal Zakat

Aplikasi web pengelolaan zakat fitrah dan zakat maal berbasis **Laravel 13**, dilengkapi **Data Warehouse (`zakat_dw`)**, **Dashboard Analitik OLAP (`/analitik`)** dengan peta sebaran 2D/3D, **ETL Pentaho Data Integration (Spoon)**, serta **skema OLAP Mondrian**.

---

## Arsitektur Singkat

Aplikasi memisahkan database operasional (OLTP) dan database analitik (OLAP):

| Database | Variabel `.env` | Fungsi |
|---|---|---|
| `zakat_db` | `DB_DATABASE` | Database operasional ternormalisasi: akun, panti mitra, stok 38 gudang provinsi, transaksi fitrah & maal, penyaluran, bukti serah terima, harga emas. |
| `zakat_dw` | `DW_DATABASE` | Data warehouse (7 tabel dimensi, 4 tabel fakta, 1 `etl_log`) untuk dashboard `/analitik`, peta pemerataan, dan query OLAP. |

### Peran Pengguna
- **Muzakki (`pemberi`)**: kalkulator zakat fitrah & maal, pemilihan panti terverifikasi, simulasi pembayaran (QRIS, Virtual Account, E-Wallet), riwayat transaksi & bukti serah terima.
- **Penanggung Jawab Panti (`yayasan`)**: pengajuan profil panti, pembaruan kebutuhan, permintaan bantuan, unggah bukti penerimaan.
- **Panitia (`panitia`)**: verifikasi panti, pengelolaan stok beras per gudang provinsi, alokasi & pengiriman distribusi, unggah bukti penyaluran, akses dashboard `/analitik`.
- **Admin (`admin`)**: pengelolaan pengguna, pengaturan operasional (bobot fitrah, margin penyedia beras, jadwal Idulfitri, aktivasi wilayah), akses dashboard `/analitik`.

---

## Prasyarat

- **PHP 8.3+** dengan ekstensi standar Laravel (`pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `gd`)
- **Composer 2+**
- **MySQL 8+ / MariaDB 10.6+**
- **Node.js 18+ & npm** *(opsional — aset frontend sudah di-build di `public/build/`; hanya diperlukan bila mengubah kode di `resources/js/`)*
- **Pentaho Data Integration (Spoon)** & **Mondrian / Tomcat** *(opsional — hanya bila ingin menjalankan ETL Pentaho dan query MDX eksternal)*

---

## Instalasi dari Awal

### 1. Pasang Dependensi PHP
Masuk ke folder proyek, lalu jalankan:

```bash
composer install
```

*(Jika ingin mem-build ulang aset peta/frontend, jalankan juga `npm install && npm run build`.)*

### 2. Konfigurasi Lingkungan (`.env`)
Salin `.env.example` menjadi `.env`, lalu buat `APP_KEY`:

```bash
cp .env.example .env
php artisan key:generate
```

Buka `.env` dan sesuaikan koneksi database serta kredensial akun admin awal:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=zakat_db
DB_USERNAME=root
DB_PASSWORD=
DW_DATABASE=zakat_dw

# Akun admin default (digunakan oleh AdminEnvSeeder)
ADMIN_NAME="Admin Portal Zakat"
ADMIN_EMAIL=admin@zakat.com
ADMIN_PASSWORD=GantiDenganPasswordKuat123
```

### 3. Buat Database OLTP dan Data Warehouse
Jalankan query berikut di MySQL/MariaDB:

```sql
CREATE DATABASE IF NOT EXISTS zakat_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS zakat_dw CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 4. Jalankan Migrasi Database
Jalankan migrasi untuk database operasional (`zakat_db`) dan data warehouse (`zakat_dw`):

```bash
php artisan migrate
php artisan migrate --database=dw --path=database/migrations/dw
```

### 5. Jalankan Seeder
Isi data master wajib (38 gudang provinsi, 38 wilayah layanan, bank, metode pembayaran, pengaturan operasional) sekaligus akun admin dari `.env`:

```bash
php artisan db:seed
```

*(Alternatif bila `ADMIN_*` di `.env` dikosongkan: buat akun admin secara interaktif dengan `php artisan app:create-initial-admin`.)*

**Opsional — Mengisi Data Demo (untuk simulasi & analitik):**
```bash
php artisan db:seed --class=DemoAkunSeeder
php artisan db:seed --class=DemoTransaksiSeeder
```

Ringkasan seluruh seeder di `database/seeders/`:

| Seeder | Fungsi |
|---|---|
| `DatabaseSeeder` | Entry point default (`php artisan db:seed`), memanggil `OperationalSeeder` dan `AdminEnvSeeder`. |
| `OperationalSeeder` | Data master wajib: 7 bank, 38 gudang provinsi, 38 wilayah layanan, katalog beras, metode pembayaran, dan pengaturan default. |
| `AdminEnvSeeder` | Membuat atau memperbarui akun admin sesuai `ADMIN_NAME`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD` di `.env` (dilewati bila kosong). |
| `DemoAkunSeeder` | Membuat akun demo: 3 panitia, 1.200 muzakki, dan panti mitra beserta akun PJ (otomatis memanggil `DemoPantiSeeder`). |
| `DemoPantiSeeder` | Membuat panti mitra demo dasar di seluruh provinsi (dipanggil otomatis oleh `DemoAkunSeeder`). |
| `DemoTransaksiSeeder` | Membuat ±2.500 transaksi demo deterministik (2024–2026), stok beras, harga emas, dan penyalurannya. |

Daftar akun demo beserta kata sandinya tersedia di `docs/DEMO_AKUN.md`.

### 6. Sinkronisasi Harga Emas (Opsional)
Untuk menarik harga emas & kurs USD/IDR terbaru ke tabel `harga_emas`:

```bash
php artisan app:sync-gold-price
```

### 7. Jalankan ETL Data Warehouse
Isi seluruh tabel dimensi dan fakta di `zakat_dw` dari database operasional:

```bash
php artisan app:etl-dw
```

ETL juga dapat dijalankan ulang langsung dari tombol **Perbarui data** di halaman `/analitik` (login sebagai panitia atau admin).

### 8. Jalankan Aplikasi
```bash
php artisan serve
```

Buka `http://127.0.0.1:8000` di browser. Dashboard analitik tersedia di `http://127.0.0.1:8000/analitik` setelah login sebagai panitia atau admin.

---

## Perintah Artisan Utama

| Perintah | Kegunaan |
|---|---|
| `php artisan app:etl-dw` | Menjalankan ETL full refresh dari `zakat_db` ke `zakat_dw`. |
| `php artisan app:demo-reset` | Menghapus transaksi, stok beras, dan harga emas berlabel demo (`DEMO-...`) tanpa menghapus akun/data pengguna. |
| `php artisan app:create-initial-admin` | Membuat akun admin pertama secara interaktif melalui terminal. |
| `php artisan app:sync-gold-price` | Menyinkronkan harga emas acuan untuk perhitungan nisab zakat maal. |
| `php artisan app:expire-pending-orders` | Mengubah pesanan melewati batas waktu menjadi kedaluwarsa dan melepas reservasi stok. |
| `php artisan app:create-zakat-reminders` | Membuat pengingat zakat tahunan bagi muzakki. |

---

## Pengujian Otomatis

Seluruh pengujian memakai SQLite in-memory (dikonfigurasi di `phpunit.xml`), sehingga tidak mengubah database MySQL/MariaDB:

```bash
php artisan test
```

---

## ETL Pentaho & OLAP Mondrian (Opsional)

- **Pentaho Data Integration (`ETL_SPOON_ZAKAT/`)**: berisi job `etl_zakat_dw.kjb`, 12 transformasi `.ktr`, `dim_lokasi.csv`, dan `jalankan_etl.bat`. Baca petunjuk lengkap di `ETL_SPOON_ZAKAT/README_ETL_SPOON.md`. Sesuaikan parameter `SRC_DB` (misal `zakat_db`) dan `DW_DB` (`zakat_dw`) saat menjalankan job.
- **Mondrian & JPivot (`olap-mondrian/`)**: berisi skema `zakat_dw.mondrian.xml` (5 shared dimension, 4 cube), 9 query MDX di `olap-mondrian/query_olap.mdx`, dan 5 halaman JPivot di `olap-mondrian/jpivot/`.
- **Panduan DW & Contoh Query OLAP SQL**: lihat `docs/DW_PANDUAN.md` dan diagram skema di `docs/ERD_Data_Warehouse_Portal_Zakat.svg`.

---

## Struktur Folder Utama

```text
├── app/                # Controller, Model, Command Artisan, Middleware, Support (OLAP/ETL)
├── bootstrap/          # Bootstrap aplikasi Laravel
├── config/             # Konfigurasi aplikasi, database (oltp + dw), dan admin
├── database/           # Migrations (OLTP & migrations/dw/), seeders, factories, data wilayah
├── docs/               # Panduan DW, daftar akun demo, dan ERD Data Warehouse
├── ETL_SPOON_ZAKAT/    # Job & transformasi ETL Pentaho Spoon (.kjb, .ktr)
├── olap-mondrian/      # Skema Mondrian (.xml), query MDX, dan halaman JPivot (.jsp)
├── public/             # Entry point web, aset frontend ter-build (build/), peta (geo/), gambar
├── resources/          # Template Blade (views/), sumber JS peta (js/peta/), CSS
├── routes/             # Definisi route web & analitik
├── scripts/            # Script pengolahan data peta
├── storage/            # File unggahan, cache, session, dan log runtime
└── tests/              # Suite pengujian PHPUnit (Feature & Unit)
```
