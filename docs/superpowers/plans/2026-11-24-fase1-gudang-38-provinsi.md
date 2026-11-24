# Fase 1 – 38 Gudang Provinsi dan Stok per Gudang: Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Setiap provinsi (38) memiliki gudang di ibu kotanya. Checkout fitrah hanya memakai beras dari gudang provinsi panti tujuan.

**Architecture:** Data referensi 38 provinsi disimpan dalam satu file PHP (`database/data/provinsi.php`) dan dipakai `OperationalSeeder` secara idempoten: wilayah lama dipindahkan ke gudang provinsinya, wilayah yang belum ada dibuat. Perhitungan stok tersedia per gudang dipusatkan di satu kelas `App\Support\StokGudang`, lalu dipakai checkout fitrah, halaman gudang panitia, dan pengaman distribusi.

**Tech Stack:** Laravel 13, PHP 8.5 (Laragon), MySQL 8 (dev) / SQLite in-memory (test), Blade + JS biasa, PHPUnit 12.

**Spec:** `docs/superpowers/specs/2026-11-24-dw-peta-3d-design.md` (bagian 5.1)

### Peta fase (rencana terpisah, ditulis saat fasenya tiba)
1. **Fase 1 – 38 gudang dan stok per gudang (rencana ini)**
2. Fase 2 – metode pembayaran
3. Fase 3 – lupa kata sandi dan Kotak Surat Demo
4. Fase 4 – data demo dan `app:demo-reset`
5. Fase 5 – `zakat_dw` dan ETL
6. Fase 6 – dashboard OLAP
7. Fase 7 – peta 3D dan 38 tokoh
8. Fase 8 – dokumen presentasi

## Global Constraints

- Semua perintah memakai PHP Laragon: `& "C:\laragon\bin\php\php-8.5.10-nts-Win32-vs17-x64\php.exe" artisan …` (disingkat `php artisan …` di bawah). `php` di PATH adalah PHP 8.2 milik XAMPP dan **tidak boleh** dipakai.
- Test: `php artisan test` (SQLite in-memory dari `phpunit.xml`). Semua test lama harus tetap lulus.
- Gudang `SBY-PUSAT` (Gudang Pusat Surabaya) tetap ada dan menjadi gudang Jawa Timur. Kode dan namanya tidak diubah.
- Hari batas fitrah: Jawa Timur 5; Jawa Tengah dan DI Yogyakarta 7; Jawa Barat, DKI Jakarta, dan Banten 10; Sumatera, Bali, NTB, Kalimantan, dan Sulawesi 10; Maluku, Maluku Utara, NTT, dan keenam provinsi Papua 14.
- Tarif awal setiap wilayah sama: `biaya_tetap` 3000, `biaya_per_km_kg` 8.
- Nama provinsi dan kota harus **persis** sama dengan daftar di `resources/views/auth/register.blade.php` (baris 633–671).
- Wilayah baru dibuat dengan `is_active=false`; admin yang mengaktifkannya.
- Uang dan berat memakai BCMath (`bcadd`, `bcsub`, `bccomp`) dengan string berskala 2, mengikuti kode yang ada.
- Pesan untuk pengguna ditulis dalam Bahasa Indonesia.
- Satu commit lokal per task, diakhiri `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`. Tidak ada push.

## Review Focus

1. **Pesanan lama yang reservasinya memakai lot dari gudang lain** (dibuat sebelum fase ini) lalu dimasukkan ke perjalanan gudang provinsi panti. Harus ditolak dengan pesan jelas, bukan stok gudang yang salah ikut dikurangi. → test di Task 5.
2. **Panti dipilih, tetapi jenis beras yang dipilih hanya punya stok di gudang provinsi lain.** Server harus menolak dengan pesan yang menyebut gudang wilayah panti, walau stok nasional cukup. → test di Task 2.
3. **Menjalankan `OperationalSeeder` dua kali** di database yang sudah berisi data (misalnya `zakat_uas` milik pengguna). Tidak boleh ada gudang, wilayah, atau tarif ganda, dan `yayasan.wilayah_layanan_id` lama tetap valid. → test di Task 1.
4. **Form fitrah sebelum panti dipilih.** Semua pilihan beras dinonaktifkan dengan keterangan "Pilih panti terlebih dahulu", dan tombol pesan tidak bisa ditekan. Setelah validasi gagal, pilihan lama (`old()`) dipulihkan dengan benar. → test di Task 3.
5. **Admin mengaktifkan semua wilayah sebelum tanggal Idulfitri diisi.** Tidak ada wilayah yang aktif, dan muncul pesan yang menjelaskan alasannya. → test di Task 6.

---

### Task 1: Data referensi 38 provinsi dan seeder idempoten

**Files:**
- Create: `database/data/provinsi.php`
- Modify: `database/seeders/OperationalSeeder.php` (ganti blok gudang dan wilayah pada baris 29–79; blok bank dan pengaturan tetap)
- Test: `tests/Feature/OperationalSeederProvinsiTest.php`

**Interfaces:**
- Produces: `database/data/provinsi.php` mengembalikan `array<int, array{provinsi: string, kode_gudang: string, ibu_kota: string, hari_batas_fitrah: int, zona_het: int, kelompok: string}>` dengan tepat 38 elemen. Fase 4 (demo) dan Fase 5 (`dim_lokasi`) memakai file yang sama. `kelompok` ∈ `Sumatera`, `Jawa`, `Bali & Nusa Tenggara`, `Kalimantan`, `Sulawesi`, `Maluku`, `Papua`. `zona_het` ∈ 1, 2, 3 (Zona 1: Jawa, Lampung, Sumatera Selatan, Bali, NTB, semua Sulawesi; Zona 3: Maluku, Maluku Utara, semua Papua; sisanya Zona 2).

Isi `ibu_kota` (nama persis dari daftar registrasi) dan `kode_gudang`:

| Provinsi | ibu_kota | kode_gudang |
| --- | --- | --- |
| Aceh | Banda Aceh | GDG-ACEH |
| Sumatera Utara | Kota Medan | GDG-SUMUT |
| Sumatera Barat | Kota Padang | GDG-SUMBAR |
| Riau | Kota Pekanbaru | GDG-RIAU |
| Kepulauan Riau | Kota Tanjungpinang | GDG-KEPRI |
| Jambi | Kota Jambi | GDG-JAMBI |
| Sumatera Selatan | Kota Palembang | GDG-SUMSEL |
| Kepulauan Bangka Belitung | Kota Pangkalpinang | GDG-BABEL |
| Bengkulu | Kota Bengkulu | GDG-BENGKULU |
| Lampung | Kota Bandar Lampung | GDG-LAMPUNG |
| DKI Jakarta | Kota Jakarta Pusat | GDG-DKI |
| Jawa Barat | Kota Bandung | GDG-JABAR |
| Banten | Kota Serang | GDG-BANTEN |
| Jawa Tengah | Kota Semarang | GDG-JATENG |
| DI Yogyakarta | Kota Yogyakarta | GDG-DIY |
| Jawa Timur | Kota Surabaya | SBY-PUSAT |
| Bali | Kota Denpasar | GDG-BALI |
| Nusa Tenggara Barat | Kota Mataram | GDG-NTB |
| Nusa Tenggara Timur | Kota Kupang | GDG-NTT |
| Kalimantan Barat | Kota Pontianak | GDG-KALBAR |
| Kalimantan Tengah | Kota Palangka Raya | GDG-KALTENG |
| Kalimantan Selatan | Kota Banjarbaru | GDG-KALSEL |
| Kalimantan Timur | Kota Samarinda | GDG-KALTIM |
| Kalimantan Utara | Kab. Bulungan | GDG-KALTARA |
| Sulawesi Utara | Kota Manado | GDG-SULUT |
| Gorontalo | Kota Gorontalo | GDG-GORONTALO |
| Sulawesi Tengah | Kota Palu | GDG-SULTENG |
| Sulawesi Barat | Kab. Mamuju | GDG-SULBAR |
| Sulawesi Selatan | Kota Makassar | GDG-SULSEL |
| Sulawesi Tenggara | Kota Kendari | GDG-SULTRA |
| Maluku | Kota Ambon | GDG-MALUKU |
| Maluku Utara | Kota Tidore Kepulauan | GDG-MALUT |
| Papua | Kota Jayapura | GDG-PAPUA |
| Papua Barat | Kab. Manokwari | GDG-PABAR |
| Papua Selatan | Kab. Merauke | GDG-PASEL |
| Papua Tengah | Kab. Nabire | GDG-PATENG |
| Papua Pegunungan | Kab. Jayawijaya | GDG-PAPEG |
| Papua Barat Daya | Kota Sorong | GDG-PBD |

Nama gudang: `"Gudang {Provinsi}"`, kecuali `SBY-PUSAT` yang tetap bernama "Gudang Pusat Surabaya". `kota_kabupaten` gudang = `ibu_kota`.

- [ ] **Step 1: Tulis test yang gagal**

```php
class OperationalSeederProvinsiTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeder_creates_one_warehouse_region_and_rate_per_province(): void
    {
        $this->seed(OperationalSeeder::class);
        $this->assertSame(38, DB::table('gudang')->count());
        $this->assertSame(38, DB::table('wilayah_layanan')->count());
        $this->assertSame(38, DB::table('tarif_pengiriman')->whereNull('berlaku_sampai')->count());
        $this->assertDatabaseHas('gudang', ['kode' => 'SBY-PUSAT', 'nama' => 'Gudang Pusat Surabaya', 'provinsi' => 'Jawa Timur']);
        $this->assertDatabaseHas('gudang', ['kode' => 'GDG-PBD', 'provinsi' => 'Papua Barat Daya', 'kota_kabupaten' => 'Kota Sorong']);
        $papua = DB::table('wilayah_layanan')->where('provinsi', 'Papua Pegunungan')->first();
        $this->assertSame(14, (int) $papua->hari_batas_fitrah);
        $this->assertSame(0, (int) $papua->is_active);
        $this->assertSame(5, (int) DB::table('wilayah_layanan')->where('provinsi', 'Jawa Timur')->value('hari_batas_fitrah'));
        // setiap wilayah menunjuk gudang provinsinya sendiri
        $this->assertSame(0, DB::table('wilayah_layanan')
            ->join('gudang', 'gudang.id', '=', 'wilayah_layanan.gudang_id')
            ->whereColumn('gudang.provinsi', '!=', 'wilayah_layanan.provinsi')->count());
    }

    public function test_seeder_is_idempotent_and_moves_legacy_java_regions_without_breaking_panti_links(): void
    {
        // kondisi lama: Jawa Barat menempel di gudang Surabaya dan sudah dipakai panti
        $sby = DB::table('gudang')->insertGetId(['kode' => 'SBY-PUSAT', 'nama' => 'Gudang Pusat Surabaya', 'provinsi' => 'Jawa Timur', 'kota_kabupaten' => 'Kota Surabaya', 'is_active' => true]);
        $jabar = DB::table('wilayah_layanan')->insertGetId(['gudang_id' => $sby, 'nama' => 'Jawa Barat', 'provinsi' => 'Jawa Barat', 'hari_batas_fitrah' => 10, 'is_active' => true]);
        $yayasan = /* insert yayasan verified di Jawa Barat dengan wilayah_layanan_id = $jabar */;

        $this->seed(OperationalSeeder::class);
        $this->seed(OperationalSeeder::class);

        $this->assertSame(38, DB::table('gudang')->count());
        $this->assertSame(38, DB::table('wilayah_layanan')->count());
        $this->assertSame(38, DB::table('tarif_pengiriman')->whereNull('berlaku_sampai')->count());
        $this->assertSame($jabar, DB::table('yayasan')->where('id', $yayasan)->value('wilayah_layanan_id'));
        $this->assertSame('GDG-JABAR', DB::table('wilayah_layanan')->join('gudang', 'gudang.id', '=', 'wilayah_layanan.gudang_id')->where('wilayah_layanan.id', $jabar)->value('gudang.kode'));
        $this->assertSame(1, (int) DB::table('wilayah_layanan')->where('id', $jabar)->value('is_active')); // status aktif lama dipertahankan
    }

    public function test_reference_file_matches_registration_province_names(): void
    {
        $data = require database_path('data/provinsi.php');
        $this->assertCount(38, $data);
        $register = file_get_contents(resource_path('views/auth/register.blade.php'));
        foreach ($data as $p) {
            $this->assertStringContainsString('"'.$p['provinsi'].'": [', $register);
            $this->assertStringContainsString('"'.$p['ibu_kota'].'"', $register);
        }
    }
}
```

(Lengkapi baris `$yayasan = …` dengan kolom wajib yayasan seperti di `FitrahCheckoutControllerTest::createCheckoutData`.)

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=OperationalSeederProvinsiTest`
Expected: FAIL (jumlah gudang 1, file `provinsi.php` belum ada)

- [ ] **Step 3: Buat `database/data/provinsi.php` dan ubah `OperationalSeeder::run()`**

Untuk setiap provinsi:
1. `updateOrInsert` gudang berdasarkan `kode`. Nama dan kota hanya diisi saat gudang baru dibuat, supaya gudang yang sudah ada tidak berubah nama.
2. Cari `wilayah_layanan` dengan `provinsi` = P. Kalau ada, set `gudang_id` ke gudang P (jangan ubah `is_active` atau `batas_checkout_at`); kalau belum ada, insert dengan `nama` = P, `hari_batas_fitrah` dari data, dan `is_active=false`.
3. Kalau wilayah itu belum punya tarif dengan `berlaku_sampai IS NULL`, insert tarif 3000/8.

Blok bank dan pengaturan tidak diubah.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test --filter=OperationalSeederProvinsiTest`
Expected: PASS (3 test)

- [ ] **Step 5: Jalankan seluruh test dan seeder di database lokal**

Run: `php artisan test` → Expected: semua PASS
Run: `php artisan db:seed --class=OperationalSeeder --force` → lalu cek `SELECT COUNT(*) FROM zakat_uas.gudang` = 38

- [ ] **Step 6: Commit**

```bash
git add database/data/provinsi.php database/seeders/OperationalSeeder.php tests/Feature/OperationalSeederProvinsiTest.php
git commit -m "feat: gudang dan wilayah layanan untuk 38 provinsi"
```

---

### Task 2: Stok per gudang di checkout fitrah

**Files:**
- Create: `app/Support/StokGudang.php`
- Modify: `app/Http/Controllers/FitrahCheckoutController.php:94-172` (`store`)
- Test: `tests/Unit/StokGudangTest.php` (memakai `Tests\TestCase` + `LazilyRefreshDatabase`), `tests/Feature/FitrahCheckoutControllerTest.php`

**Interfaces:**
- Produces:
  - `StokGudang::tersedia(int $gudangId): array<int, string>`: `[katalog_beras_id => tersedia_kg]` untuk katalog aktif. `tersedia_kg` = jumlah `lot_beras.sisa_kg` dari lot yang `pembelian_beras.gudang_id = $gudangId`, dikurangi jumlah `reservasi_stok.jumlah_kg` berstatus `active` atas lot-lot itu. Hanya nilai > 0 yang dimasukkan. String berskala 2.
  - `StokGudang::lotFifo(int $gudangId, int $katalogId, bool $lock = false): Collection` berisi lot (`id`, `sisa_kg`, `harga_beli_per_kg`) dengan `sisa_kg > 0`, hanya di gudang itu, urut `tanggal_masuk`, lalu `id`. Kalau `$lock` true, memakai `lockForUpdate()`.
- Consumes: `wilayah_layanan.gudang_id` lewat `yayasan.wilayah_layanan_id`.

- [ ] **Step 1: Tulis test yang gagal**

`tests/Unit/StokGudangTest.php`:
- `test_available_stock_is_counted_per_warehouse_minus_active_reservations`: ada lot 100 kg di gudang A dan 40 kg di gudang B untuk katalog yang sama; reservasi active 30 kg di lot A dan reservasi `cancelled` 10 kg di lot A. Hasil: `tersedia(A)[katalog] === '70.00'`, `tersedia(B)[katalog] === '40.00'`, dan gudang C tanpa lot menghasilkan `[]`.
- `test_fifo_lots_only_come_from_the_requested_warehouse`: dua lot di gudang A (tanggal 1 Maret dan 5 Maret) dan satu lot lebih tua di gudang B (1 Januari). `lotFifo(A, katalog)->pluck('id')` hanya berisi kedua lot A, urut tanggal.

Tambahkan di `FitrahCheckoutControllerTest`:
- `test_checkout_uses_only_rice_from_the_panti_province_warehouse`: panti di Jawa Timur; lot katalog 200 kg di gudang Jawa Barat dan 10 kg di gudang Jawa Timur. Pesanan 5 jiwa (12,5 kg) ditolak dengan `assertSessionHasErrors(['katalog_beras_id' => 'Stok beras ini di gudang wilayah panti tidak cukup untuk jumlah jiwa tersebut. Pilih jenis beras atau panti lain.'])` dan `assertNoOrderCreated()`. Pesanan 4 jiwa (10 kg) berhasil, dan `reservasi_stok` hanya menunjuk lot Jawa Timur.
- Ubah `createCheckoutData()` agar memanggil `OperationalSeeder` (yang kini membuat 38 gudang). Lot tetap dibuat di gudang `SBY-PUSAT` dan wilayah `Jawa Timur`, sehingga test lama tidak berubah maksudnya.

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter="StokGudangTest|test_checkout_uses_only_rice"`
Expected: FAIL (`StokGudang` belum ada; checkout memakai lot gudang Jawa Barat)

- [ ] **Step 3: Implementasikan `StokGudang` dan pakai di `store()`**

- Query `$tujuan` menambahkan `wilayah_layanan.gudang_id as gudang_id`.
- Ganti query `$lot` (baris 140–146) dengan `StokGudang::lotFifo($tujuan->gudang_id, $produk->id, lock: true)`. Perhitungan `$terpesan` dan loop FIFO tetap.
- Ganti pesan stok kurang (baris 171) dengan: `Stok beras ini di gudang wilayah panti tidak cukup untuk jumlah jiwa tersebut. Pilih jenis beras atau panti lain.`

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test`
Expected: semua PASS, termasuk 6 test lama `FitrahCheckoutControllerTest`

- [ ] **Step 5: Commit**

```bash
git add app/Support/StokGudang.php app/Http/Controllers/FitrahCheckoutController.php tests/Unit/StokGudangTest.php tests/Feature/FitrahCheckoutControllerTest.php
git commit -m "feat: checkout fitrah memakai stok gudang provinsi panti"
```

---

### Task 3: Form fitrah – stok mengikuti panti yang dipilih

**Files:**
- Modify: `app/Http/Controllers/FitrahCheckoutController.php:17-75` (`index`)
- Modify: `resources/views/muzakki/fitrah.blade.php` (urutan fieldset, atribut data, dan script di baris 88–140)
- Test: `tests/Feature/FitrahCheckoutControllerTest.php`

**Interfaces:**
- Consumes: `StokGudang::tersedia(int): array` (Task 2).
- Produces (dipakai view):
  - `$panti` mendapat properti `gudang_id` dan `nama_gudang`.
  - `$stokPerGudang`: `array<int gudang_id, array<int katalog_id, string kg>>` untuk gudang dari panti yang ditampilkan.
  - `$beras` = katalog aktif yang tersedia > 0 di **salah satu** gudang tersebut, urut `harga_per_kg`.

Perilaku view:
- Fieldset **panti dipindah ke atas** fieldset beras.
- Kartu panti mendapat `data-gudang="{{ $item->gudang_id }}"` dan baris `<small>Dikirim dari {{ $item->nama_gudang }}</small>`.
- Kartu beras tidak lagi memakai `data-tersedia`. Script membaca `const stokPerGudang = @json($stokPerGudang);`.
- Saat panti terpilih: tersedia = `stokPerGudang[gudang][katalog] ?? 0`, dan teks status menjadi `Tersedia {kg} kg di {nama gudang}` atau `Stok belum cukup di {nama gudang}`.
- Saat belum ada panti terpilih: semua radio beras `disabled`, status `Pilih panti terlebih dahulu`, dan tombol pesan `disabled`.
- Pengecekan kapasitas panti tetap.

- [ ] **Step 1: Tulis test yang gagal**

- `test_form_lists_rice_with_stock_in_any_selectable_warehouse_and_exposes_stock_per_warehouse`: lot di gudang Jawa Timur (panti terpilih tersedia); `GET muzakki.fitrah` → `assertSee('data-gudang="'.$gudangJatim.'"', false)`, `assertSee('Dikirim dari Gudang Pusat Surabaya')`, `assertSee('Pilih panti terlebih dahulu')`, dan `assertViewHas('stokPerGudang', fn ($s) => $s[$gudangJatim][$berasId] === '200.00')`.
- `test_rice_only_in_unrelated_warehouse_is_not_listed`: katalog kedua hanya punya lot di gudang Papua (tidak ada panti Papua yang bisa dipilih) → `assertDontSee` nama katalog kedua.
- Test lama `test_form_displays_capacity_and_required_weight_from_preserved_input` harus tetap lulus.

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=FitrahCheckoutControllerTest`
Expected: FAIL pada dua test baru

- [ ] **Step 3: Ubah `index()` dan view sesuai Interfaces**

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test --filter=FitrahCheckoutControllerTest`
Expected: PASS

- [ ] **Step 5: Cek manual di browser**

Pakai akun muzakki di http://localhost:8000. Siapkan data: aktifkan wilayah Jawa Timur, satu panti terverifikasi di Jawa Timur, dan satu lot di Gudang Pusat Surabaya. Lalu cek di halaman fitrah:
- sebelum memilih panti, beras terkunci
- setelah memilih panti, angka stok gudangnya muncul
- jumlah jiwa melebihi stok membuat status "Stok belum cukup"

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/FitrahCheckoutController.php resources/views/muzakki/fitrah.blade.php tests/Feature/FitrahCheckoutControllerTest.php
git commit -m "feat: form fitrah menampilkan stok gudang panti yang dipilih"
```

---

### Task 4: Halaman gudang panitia – stok per gudang

**Files:**
- Modify: `app/Http/Controllers/InventoryController.php:30-75` (`index`)
- Modify: `resources/views/panitia/gudang.blade.php`
- Test: `tests/Feature/InventoryStokGudangTest.php`

**Interfaces:**
- Produces (view):
  - `$stokGudang`: koleksi baris `{gudang_id, nama_gudang, provinsi, katalog_beras_id, nama_beras, sisa_kg, reservasi_kg, tersedia_kg}`. Hanya kombinasi yang punya lot; urut provinsi lalu nama beras.
  - Daftar `$lot` mendapat kolom `nama_gudang`.
- Tampilan: kartu baru **"Stok per gudang"** berisi tabel Gudang | Jenis beras | Sisa lot (kg) | Ditahan pesanan (kg) | Tersedia (kg), dengan filter `<select>` provinsi (query `?gudang_id=`). Kolom "Gudang" juga ditambahkan di tabel lot. Kartu katalog nasional yang lama tetap ada, dengan label "Total nasional".

- [ ] **Step 1: Tulis test yang gagal**

`test_panitia_sees_available_stock_per_warehouse`: panitia aktif; lot 100 kg di gudang Jawa Timur dan 40 kg di gudang Bali untuk katalog yang sama; reservasi active 15 kg di lot Jawa Timur. `GET panitia.gudang.index` → `assertViewHas('stokGudang')` berisi baris Jawa Timur dengan `tersedia_kg = '85.00'` dan baris Bali `'40.00'`; `assertSee('Stok per gudang')`. Dengan `?gudang_id={bali}`, hanya baris Bali yang muncul.

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=InventoryStokGudangTest`
Expected: FAIL

- [ ] **Step 3: Implementasikan query dan tampilan.** Hitung `tersedia_kg` dengan aturan yang sama seperti `StokGudang::tersedia`. Satu query `GROUP BY` gudang dan katalog sudah cukup; tidak perlu memanggil `tersedia()` per gudang.

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test`
Expected: semua PASS

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/InventoryController.php resources/views/panitia/gudang.blade.php tests/Feature/InventoryStokGudangTest.php
git commit -m "feat: panitia melihat stok tersedia per gudang"
```

---

### Task 5: Pengaman distribusi – beras pesanan harus dari gudang perjalanan

**Files:**
- Modify: `app/Http/Controllers/DistributionController.php` (`addStop`, setelah loop validasi pesanan sekitar baris 141–146)
- Test: `tests/Feature/DistributionGudangTest.php`

**Interfaces:**
- Consumes: `reservasi_stok` → `lot_beras` → `pembelian_beras.gudang_id`.

Aturan: kalau ada `reservasi_stok` berstatus `active` milik pesanan yang dipilih, dan lotnya berasal dari pembelian di gudang selain `$perjalanan->gudang_id`, maka `abort(422, 'Beras pesanan disiapkan di gudang lain. Buat perjalanan dari gudang asal beras pesanan.')`. Tidak ada titik atau alokasi yang dibuat.

- [ ] **Step 1: Tulis test yang gagal**

- `test_cannot_add_order_whose_reserved_rice_is_in_another_warehouse`: perjalanan dari Gudang Jawa Barat; panti berada di wilayah Jawa Barat; pesanan fitrah `simulated_paid` ke panti itu dengan reservasi active pada lot gudang Jawa Timur. `POST panitia.titik.store` → `assertStatus(422)`; `titik_pengiriman` dan `alokasi_transaksi` kosong; `status_penyaluran` tetap `menunggu_alokasi`.
- `test_order_with_rice_from_trip_warehouse_is_added`: kondisi sama, tetapi lot di gudang Jawa Barat → redirect sukses dan `alokasi_transaksi` berisi 1 baris berstatus `dijadwalkan`.

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=DistributionGudangTest`
Expected: FAIL pada test pertama (pesanan ikut ditambahkan)

- [ ] **Step 3: Tambahkan pengecekan di `addStop`**

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test`
Expected: semua PASS

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/DistributionController.php tests/Feature/DistributionGudangTest.php
git commit -m "fix: tolak alokasi pesanan yang berasnya di gudang lain"
```

---

### Task 6: Admin – aktifkan semua wilayah sekaligus

**Files:**
- Modify: `routes/web.php` (grup admin): `Route::post('/wilayah/aktifkan-semua', [AdminController::class, 'activateAllRegions'])->name('wilayah.activate-all');`
- Modify: `app/Http/Controllers/AdminController.php` (method baru), `resources/views/admin/dashboard.blade.php` (tombol di atas tabel wilayah)
- Test: `tests/Feature/AdminActivateRegionsTest.php`

**Interfaces:**
- Produces: `AdminController::activateAllRegions(): RedirectResponse`. Method ini mengaktifkan setiap wilayah yang `batas_checkout_at` di masa depan dan punya tarif berlaku, lalu melewati sisanya. Satu baris `audit_log` dicatat. Pesan sukses: `"{n} wilayah diaktifkan."`; kalau ada yang dilewati, tambahkan `" {m} wilayah dilewati karena batas checkout belum diisi atau sudah lewat."` Kalau n = 0, kembalikan error `wilayah`: `Belum ada wilayah yang bisa diaktifkan. Simpan tanggal Idulfitri di Pengaturan operasional terlebih dahulu.`
- Dengan 38 wilayah, mengaktifkan satu per satu terlalu lama untuk demo.

- [ ] **Step 1: Tulis test yang gagal**

- `test_activate_all_only_activates_regions_with_future_deadline`: seed, isi `batas_checkout_at` masa depan untuk 30 wilayah dan masa lalu untuk 8 → 30 aktif, 8 tidak; session success berisi `30 wilayah diaktifkan. 8 wilayah dilewati`.
- `test_activate_all_without_deadlines_shows_explanation`: semua `batas_checkout_at` null → `assertSessionHasErrors(['wilayah' => 'Belum ada wilayah yang bisa diaktifkan. Simpan tanggal Idulfitri di Pengaturan operasional terlebih dahulu.'])` dan tidak ada wilayah yang aktif.
- `test_non_admin_cannot_activate_all`: panitia → 403.

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=AdminActivateRegionsTest`
Expected: FAIL (route belum ada)

- [ ] **Step 3: Implementasikan route, method, dan tombol** ("Aktifkan semua wilayah yang siap", gaya `btn btn-success`).

- [ ] **Step 4: Jalankan test, pastikan lulus**

Run: `php artisan test`
Expected: semua PASS

- [ ] **Step 5: Commit**

```bash
git add routes/web.php app/Http/Controllers/AdminController.php resources/views/admin/dashboard.blade.php tests/Feature/AdminActivateRegionsTest.php
git commit -m "feat: admin dapat mengaktifkan semua wilayah yang siap sekaligus"
```

---

### Task 7: Perbarui dokumentasi proyek

**Files:**
- Modify: `PANDUAN_LENGKAP_PORTAL_ZAKAT.md` (bagian 3.1, 3.4, 3.5, 4.2: sebut 38 gudang, stok per gudang, dan rumus stok tersedia per gudang)
- Modify: `!wajib_baca.md` (tambahkan satu catatan berita bertanggal 24 November 2026 di bagian atas, mengikuti gaya catatan yang ada)

- [ ] **Step 1: Ubah rumus stok tersedia di panduan menjadi**

`stok tersedia di gudang G = SUM(lot_beras.sisa_kg untuk lot dari pembelian di G) − SUM(reservasi_stok.jumlah_kg berstatus active atas lot-lot itu)`, dan jelaskan bahwa `katalog_beras.stock` adalah total nasional.

- [ ] **Step 2: Commit**

```bash
git add PANDUAN_LENGKAP_PORTAL_ZAKAT.md "!wajib_baca.md"
git commit -m "docs: 38 gudang provinsi dan stok per gudang"
```
