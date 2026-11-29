# Fase 4 – Data Demo dan `app:demo-reset` Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Satu perintah mengisi data demo yang realistis (Januari 2024 – November 2026) untuk data warehouse dan peta, dan satu perintah menghapusnya tanpa menyentuh data buatan pengguna.

**Architecture:** `DemoSeeder` memanggil bagian-bagian kecil di `database/seeders/Demo/`, memakai seed acak tetap dan insert berkelompok. Semua baris demo dapat dikenali (email `@demo.test`, kode berawalan `DEMO-`), sehingga `app:demo-reset` bisa menghapusnya secara berurutan.

**Tech Stack:** Laravel 13, PHP 8.5, MySQL 8 / SQLite (test), PHPUnit 12.

**Spec:** `docs/superpowers/specs/2026-11-24-dw-peta-3d-design.md` (bagian 5.4)

## Global Constraints

- **Seeder berskala penuh dijalankan oleh pengguna**, bukan oleh agen (aturan laptop: agen tidak menjalankan generator data besar). Agen hanya menjalankan test dengan skala kecil.
- `php artisan db:seed --class=DemoSeeder`; tidak masuk `migrate --seed`. Menolak jalan bila data transaksi demo sudah ada, dengan pesan `Data demo sudah ada. Jalankan php artisan app:demo-reset terlebih dahulu.`
- Deterministik: seed acak `20261129`, tanggal akhir tetap `2026-11-29`.
- Skala penuh: 3 panitia, sekitar 200 panti (38 dari `DemoPantiSeeder` tetap), 1.200 muzakki, 5.000 transaksi. Skala diatur lewat `config('demo.skala')` (default 1.0; test memakai 0.02).
- Sebaran tidak merata: Jawa terbanyak; sebagian kabupaten/kota tanpa panti. Nama kabupaten/kota dari `database/data/wilayah.php` (disalin persis dari form registrasi).
- Menumpuk di Ramadan (Idulfitri `2024-04-10`, `2025-03-31`, `2026-03-20`); fitrah dominan saat Ramadan, maal lebih tersebar. Porsi e-wallet naik tiap tahun. 10–15% batal/kedaluwarsa.
- Harga beras: medium beli 12.100–14.100 (2024), 12.500–13.600 (2025), 12.800–13.200 (2026); premium +1.500–2.000; Zona 2 +500; Zona 3 +1.900; variasi ±3%.
- Emas bulanan: 1.130.000 (Jan 2024) → 1.500.000 (Des 2024) → 1.705.000 (Feb 2025) → 1.933.000 (Agu 2025) → 2.340.000 (Nov 2025) → 2.488.000 (Jan 2026) → 2.918.000 (Feb 2026) → 2.514.000 (Nov 2026), titik antara diinterpolasi. Karena checkout memakai baris `id` terbesar, baris harga terakhir yang disisipkan harus sama dengan harga terbaru milik pengguna bila ada.
- Akun, panti, stok, dan transaksi **buatan pengguna tidak boleh berubah atau terhapus**.
- Semua akun demo: email `@demo.test`, kata sandi `Panti12345`; dicatat di `docs/DEMO_AKUN.md`.
- Branch `fase4-data-demo`; satu commit per task dengan `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`; tanpa push.

## Review Focus

1. Menjalankan seeder dua kali → ditolak, tidak ada duplikat. → Task 3.
2. `app:demo-reset` pada database yang juga berisi data pengguna → data pengguna utuh, stok pengguna sama. → Task 4.
3. Stok tidak negatif dan reservasi tidak melebihi sisa lot. → Task 3.
4. Harga emas terbaru milik pengguna tetap yang dipakai checkout. → Task 1.
5. Panti demo yang dipakai pengguna untuk pesanan manual → reset tidak gagal di tengah jalan; semuanya dalam satu transaksi, pesan jelas. → Task 4.

---

### Task 1: Akun, panti, vendor, jenis beras, harga emas

**Files:** Create `database/data/wilayah.php`, `database/seeders/DemoSeeder.php`, `database/seeders/Demo/PelakuDemo.php`; Modify `config/demo.php`; Test `tests/Feature/DemoSeederTest.php`

**Interfaces:**
- `database/data/wilayah.php`: `array<string provinsi, list<string kabkota>>`.
- `config('demo.skala')` float.
- `PelakuDemo::isi(): void` — panitia, muzakki (`muzakki.0001@demo.test`), panti tambahan (`panti.0039@demo.test` dst), vendor (`DEMO Vendor …`), katalog `DEMO Beras Medium` / `Premium` / `Pandan Wangi`, harga emas (`sumber` berawalan `DEMO `).

- [ ] Test: `test_wilayah_file_matches_registration_form`, `test_actors_follow_scale_and_uneven_distribution` (provinsi Jawa > provinsi Papua; ada kabupaten tanpa panti), `test_user_gold_price_remains_latest`
- [ ] Jalankan test → gagal; implementasikan; jalankan → lulus; commit `feat: pelaku data demo`

### Task 2: Stok per gudang sepanjang periode

**Files:** Create `database/seeders/Demo/StokDemo.php`; Test sama

**Interfaces:** `StokDemo::isi(): void` — pembelian (`kode_pembelian` `DEMO-BELI-…`) tiap kuartal per gudang, lot `DEMO-LOT-…`, mutasi masuk, `katalog_beras.stock`.

- [ ] Test: `test_every_warehouse_has_demo_stock_within_price_ranges`, `test_catalog_stock_equals_sum_of_lots`
- [ ] Gagal → implementasi → lulus → commit `feat: stok beras demo per gudang`

### Task 3: Transaksi lengkap dengan siklusnya

**Files:** Create `database/seeders/Demo/TransaksiDemo.php`; Test sama

**Interfaces:** `TransaksiDemo::isi(): void` — kode `DEMO-ZF-…` / `DEMO-ZM-…`; fitrah dari stok gudang provinsi panti (FIFO); transaksi sebelum November 2026 selesai (alokasi, perjalanan `DEMO-TRIP-…`, mutasi keluar, dua bukti memakai satu gambar placeholder, `penyaluran`); November 2026 tersebar di berbagai tahap; metode bayar terisi.

- [ ] Test: jumlah mengikuti skala; Ramadan lebih padat; porsi e-wallet 2026 > 2024; batal/kedaluwarsa 10–15%; total `penyaluran` = total alokasi selesai; tidak ada sisa lot negatif atau reservasi aktif > sisa; seeder kedua ditolak; dua kali jalan dari database bersih menghasilkan angka sama
- [ ] Gagal → implementasi → lulus → commit `feat: transaksi data demo`

### Task 4: `app:demo-reset`

**Files:** Create `app/Console/Commands/ResetDemoData.php`; Test `tests/Feature/DemoResetTest.php`

**Interfaces:** perintah `app:demo-reset {--force}`; menghapus hanya baris demo, urut dari anak ke induk, dalam satu transaksi, lalu menghitung ulang `katalog_beras.stock`. Bila ada data non-demo yang merujuk baris demo, batal seluruhnya dengan pesan yang menyebut tabelnya.

- [ ] Test: data pengguna utuh; tidak ada baris demo tersisa; batal bila pesanan pengguna merujuk panti demo
- [ ] Gagal → implementasi → lulus → commit `feat: perintah reset data demo`

### Task 5: Dokumentasi dan serah terima

**Files:** Modify `docs/DEMO_AKUN.md`, `PANDUAN_LENGKAP_PORTAL_ZAKAT.md`, `!wajib_baca.md`

- [ ] Tulis daftar akun contoh per role dan langkah: cadangkan database → `php artisan db:seed --class=DemoSeeder` → cek halaman Stok Gudang
- [ ] Jalankan seluruh test → lulus; commit `docs: data demo`
- [ ] Minta pengguna menjalankan seeder penuh dan melaporkan hasil/lama jalannya
