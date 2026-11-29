# Fase 2 – Metode Pembayaran (Simulasi) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Muzakki memilih QRIS, Virtual Account bank, atau e-wallet di halaman pembayaran, dan metode yang dipakai tercatat untuk analisis DW 3.

**Architecture:** Tabel referensi `metode_pembayaran` (diisi oleh migration) ditambah FK `transaksi_zakat.metode_pembayaran_id`. Logika "catat pembayaran" yang sekarang ada di `SimulationPaymentController::pay` dipindah ke satu kelas `App\Support\PembayaranSimulasi`, dipakai oleh halaman scan publik dan tombol baru di halaman pembayaran.

**Tech Stack:** Laravel 13, PHP 8.5 (Laragon), MySQL 8 (dev) / SQLite in-memory (test), Blade, endroid/qr-code, PHPUnit 12.

**Spec:** `docs/superpowers/specs/2026-11-24-dw-peta-3d-design.md` (bagian 5.2)

## Global Constraints

- Perintah memakai PHP Laragon: `& "C:\laragon\bin\php\php-8.5.10-nts-Win32-vs17-x64\php.exe" artisan …` (disingkat `php artisan …`). `php` di PATH (XAMPP 8.2) tidak boleh dipakai.
- Test: `php artisan test --exclude-filter ExampleTest` harus lulus semua (`ExampleTest` sudah gagal sejak sebelum proyek ini disentuh).
- Branch `fase2-metode-pembayaran`, dibuat dari `fase1-gudang-38-provinsi`. Satu commit per task, diakhiri `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`. Tidak ada push atau merge.
- Pembayaran tetap **simulasi**. Setiap halaman pembayaran (detail dan scan) menampilkan teks persis: `Simulasi — tidak ada uang yang ditransfer`. Tidak ada input nomor kartu, PIN, atau rekening. Nama bank/e-wallet hanya teks, tanpa logo gambar.
- Aturan lama tetap: token, batas 30 menit, `lockForUpdate`, tidak bisa membayar dua kali. Pembayaran tidak mengubah stok atau status penyaluran.
- Daftar metode (kode · kanal · nama):
  `QRIS` · `qris` · `QRIS`; `VA_BSI`/`VA_BRI`/`VA_BNI`/`VA_MANDIRI`/`VA_BCA` · `va_bank` · `Virtual Account BSI`/`BRI`/`BNI`/`Mandiri`/`BCA`; `EW_GOPAY`/`EW_OVO`/`EW_DANA`/`EW_SHOPEEPAY` · `ewallet` · `GoPay`/`OVO`/`DANA`/`ShopeePay`.
- Nomor VA dummy = prefiks (`VA_BSI` 9001, `VA_BRI` 9002, `VA_BNI` 9003, `VA_MANDIRI` 9004, `VA_BCA` 9005) diikuti id transaksi yang dipad nol menjadi 12 digit (total 16 digit).
- Pesan untuk pengguna dalam Bahasa Indonesia.
- Sebelum menjalankan migration di `zakat_uas`, buat cadangan di luar repo (aturan `!wajib_baca.md` butir 4).

## Review Focus

1. **Ganti metode lalu bayar.** Metode dan nomor VA yang tercatat harus milik pilihan terakhir; pindah dari VA ke QRIS harus mengosongkan nomor VA. → Task 2 dan 3.
2. **Klik "Saya sudah bayar" dua kali, atau setelah 30 menit lewat.** Tidak ada pembayaran ganda; pesanan kedaluwarsa tidak berubah menjadi dibayar. → Task 3.
3. **Muzakki lain membuka atau mengirim form ke pesanan orang.** 404, tidak ada perubahan. → Task 2 dan 3.
4. **Memilih metode pada pesanan yang sudah dibayar, dibatalkan, atau kedaluwarsa.** Ditolak, metode lama tidak tertimpa. → Task 2.
5. **Pesanan lama sebelum fase ini** (`metode_pembayaran = 'QR simulasi'`): halaman tetap terbuka, yang pending bisa memilih metode, yang sudah selesai tercatat sebagai QRIS. → Task 1 dan 4.

---

### Task 1: Tabel metode pembayaran, FK, dan data lama

**Files:**
- Create: `database/migrations/2026_11_29_000001_create_metode_pembayaran.php`
- Modify: `app/Http/Controllers/FitrahCheckoutController.php` dan `app/Http/Controllers/MaalCheckoutController.php` (baris `'metode_pembayaran' => 'QR simulasi'` dihapus)
- Test: `tests/Feature/MetodePembayaranMigrationTest.php`

**Interfaces:**
- Produces: tabel `metode_pembayaran` (`id`, `kode` string(30) unique, `kanal` string(20), `nama` string(100), `is_active` bool default true, `urutan` unsignedTinyInteger, timestamps) berisi 10 baris; kolom `transaksi_zakat.metode_pembayaran_id` (nullable, FK, `restrictOnDelete`). Kolom lama `metode_pembayaran` berisi kode metode atau null.
- Backfill dalam `up()`: baris dengan `metode_pembayaran = 'QR simulasi'` dan status bukan `pending` → kode `QRIS` + id QRIS; yang `pending` → keduanya null.
- `down()`: hapus FK, kolom, dan tabel.

- [ ] **Step 1: Tulis test yang gagal**

```php
public function test_migration_provides_ten_methods_grouped_by_channel(): void
{
    $this->assertSame(10, DB::table('metode_pembayaran')->count());
    $this->assertSame(['qris' => 1, 'va_bank' => 5, 'ewallet' => 4], /* hitung per kanal, urut by urutan */);
    $this->assertDatabaseHas('metode_pembayaran', ['kode' => 'VA_MANDIRI', 'kanal' => 'va_bank', 'nama' => 'Virtual Account Mandiri']);
}

public function test_legacy_orders_are_backfilled(): void
{
    // $migration = require database_path('migrations/2026_11_29_000001_create_metode_pembayaran.php');
    // $migration->down(); buat 3 pesanan 'QR simulasi' (simulated_paid, cancelled, pending) lewat BuatDataGudang; $migration->up();
    // simulated_paid & cancelled => metode_pembayaran 'QRIS', metode_pembayaran_id = id QRIS
    // pending => metode_pembayaran null, metode_pembayaran_id null
}
```

Tambahkan di test checkout fitrah dan maal yang sukses: `assertDatabaseHas('transaksi_zakat', ['id' => $transaksiId, 'metode_pembayaran' => null, 'metode_pembayaran_id' => null])`.

- [ ] **Step 2: Run** `php artisan test --filter=MetodePembayaranMigrationTest` → FAIL (tabel belum ada)
- [ ] **Step 3: Buat migration dan hapus nilai `'QR simulasi'` di dua controller**
- [ ] **Step 4: Run** `php artisan test --exclude-filter ExampleTest` → PASS
- [ ] **Step 5: Commit** `feat: tabel referensi metode pembayaran`

---

### Task 2: Memilih metode

**Files:**
- Create: `app/Support/PembayaranSimulasi.php`
- Modify: `app/Http/Controllers/SimulationPaymentController.php`, `routes/web.php` (grup muzakki)
- Test: `tests/Feature/PembayaranMetodeTest.php`

**Interfaces:**
- Produces: `PembayaranSimulasi::nomorVa(string $kodeMetode, int $transaksiId): ?string` (null untuk kode non-VA).
- Produces: `SimulationPaymentController::chooseMethod(Request $request, int $id): RedirectResponse`, route `POST /muzakki/pembayaran/{id}/metode` nama `muzakki.payment.method`, input `metode` = kode.
- Perilaku: dalam transaksi dengan baris pesanan terkunci; pemilik saja (selain itu 404); hanya `pending` yang belum lewat `expired_at` (selain itu 422 `Metode hanya dapat dipilih selagi pesanan menunggu pembayaran.`); kode tak dikenal atau nonaktif → error validasi `metode` = `Metode pembayaran tidak tersedia.`; menyimpan `metode_pembayaran_id`, `metode_pembayaran` (kode), `payment_gateway_ref` (nomor VA atau null). Redirect ke `muzakki.payment.show`.

- [ ] **Step 1: Tulis test yang gagal** (helper di file test: pesanan `pending` + baris `percobaan_pembayaran` dengan token dikenal, `qr_payload` terenkripsi)

```php
// nomorVa
assertSame('9005000000000042', PembayaranSimulasi::nomorVa('VA_BCA', 42));
assertNull(PembayaranSimulasi::nomorVa('QRIS', 42));

test_owner_chooses_va_then_switches_to_qris
  // POST metode=VA_BCA → kode VA_BCA, id sesuai, payment_gateway_ref = nomorVa('VA_BCA', $id)
  // POST metode=QRIS   → kode QRIS, payment_gateway_ref null, status tetap pending
test_other_muzakki_cannot_choose_method            // assertNotFound, kolom tetap null
#[TestWith(['simulated_paid'])] #[TestWith(['cancelled'])] #[TestWith(['expired'])]
test_method_cannot_change_when_order_not_pending   // assertStatus(422), metode lama tetap
test_pending_order_past_deadline_is_rejected       // 422
test_unknown_or_inactive_method_is_rejected        // 'XYZ' dan 'EW_OVO' (is_active=false) → assertSessionHasErrors(['metode' => 'Metode pembayaran tidak tersedia.'])
```

- [ ] **Step 2: Run** `php artisan test --filter=PembayaranMetodeTest` → FAIL (route belum ada)
- [ ] **Step 3: Implementasikan `nomorVa`, route, dan `chooseMethod`**
- [ ] **Step 4: Run** `php artisan test --exclude-filter ExampleTest` → PASS
- [ ] **Step 5: Commit** `feat: muzakki dapat memilih metode pembayaran`

---

### Task 3: Konfirmasi pembayaran bersama untuk semua kanal

**Files:**
- Modify: `app/Support/PembayaranSimulasi.php`, `app/Http/Controllers/SimulationPaymentController.php` (`pay`, `scan`, method baru `confirm`), `routes/web.php`
- Test: `tests/Feature/PembayaranMetodeTest.php`

**Interfaces:**
- Produces: `PembayaranSimulasi::catat(int $transaksiId, int $percobaanId, ?int $actorId, ?string $ip): bool`. Isinya pindahan transaksi di `pay()` (kunci pesanan dan percobaan, `false` bila sudah dibayar, `ValidationException` kunci `qr` dengan pesan lama bila tidak sah, `audit_log` aksi `pembayaran.simulasi_dibayar` dengan `detail.metode`). Tambahan: kalau `metode_pembayaran_id` masih null, isi dengan `QRIS`.
- Produces: `confirm(Request $request, int $id): RedirectResponse`, route `POST /muzakki/pembayaran/{id}/bayar` nama `muzakki.payment.confirm`, middleware `throttle:10,1`. Pemilik saja (404); metode belum dipilih → error `metode` = `Pilih metode pembayaran terlebih dahulu.`; memakai percobaan terbaru pesanan; redirect ke `muzakki.payment.show` dengan pesan `success`.
- `scan()` ikut mengambil `nama_metode` dan `kanal` (left join `metode_pembayaran`) untuk view.

- [ ] **Step 1: Tulis test yang gagal**

```php
test_confirm_button_records_chosen_method
  // pilih VA_BRI, POST confirm → simulated_paid, paid_at terisi, metode tetap VA_BRI, percobaan simulated_paid,
  // status_penyaluran tetap menunggu_alokasi, reservasi tetap active
test_confirm_without_method_is_rejected            // assertSessionHasErrors metode; status pending
test_second_confirm_does_not_pay_again             // paid_at tidak berubah (travel 1 menit), audit_log hanya 1 baris
test_expired_order_cannot_be_confirmed             // travel 31 menit → error qr; status bukan simulated_paid
test_other_muzakki_cannot_confirm                  // 404
test_scan_page_payment_without_method_records_qris // POST muzakki.payment.pay → metode QRIS
test_scan_page_payment_keeps_chosen_ewallet        // pilih EW_DANA → bayar via scan → EW_DANA
```

- [ ] **Step 2: Run** `php artisan test --filter=PembayaranMetodeTest` → FAIL
- [ ] **Step 3: Pindahkan logika ke `catat()`, tambah `confirm()` dan route**
- [ ] **Step 4: Run** `php artisan test --exclude-filter ExampleTest` → PASS
- [ ] **Step 5: Commit** `feat: konfirmasi pembayaran simulasi untuk semua metode`

---

### Task 4: Tampilan halaman pembayaran dan scan

**Files:**
- Modify: `app/Http/Controllers/SimulationPaymentController.php` (`show`)
- Modify: `resources/views/muzakki/payment.blade.php`, `resources/views/muzakki/payment-scan.blade.php`
- Test: `tests/Feature/PembayaranMetodeTest.php`

**Interfaces:**
- `show()` mengirim `$daftarMetode` (aktif, dikelompokkan per `kanal`, urut `urutan`), `$metode` (baris terpilih atau null), dan `$nomorVa`.
- Halaman detail (saat pending): label simulasi; form pilih metode berisi tiga kelompok radio berjudul `QRIS`, `Transfer Bank (Virtual Account)`, `E-Wallet` + tombol `Pakai metode ini`; lalu panel sesuai pilihan:
  - belum memilih: teks `Pilih metode pembayaran terlebih dahulu.` tanpa QR dan tanpa tombol bayar;
  - `qris`: QR + tautan seperti sekarang;
  - `ewallet`: QR + tautan, berjudul nama penyedia;
  - `va_bank`: nama bank, nomor VA, tombol `Salin` (`navigator.clipboard`), tanpa QR;
  - semua yang sudah memilih: tombol `Saya sudah bayar (simulasi)` → `muzakki.payment.confirm`.
- Halaman detail menampilkan `Metode: {nama}` bila ada, termasuk setelah dibayar/batal/kedaluwarsa, serta blok `$errors`.
- Halaman scan: label simulasi, `Metode: {nama}` (`QRIS` bila belum dipilih), tombol berganti menjadi `Saya sudah bayar (simulasi)`.

- [ ] **Step 1: Tulis test yang gagal**

```php
test_pending_page_without_method_shows_choices_but_no_pay_button
  // assertSee tiga judul kelompok, label simulasi; assertDontSee 'Saya sudah bayar (simulasi)', 'data:image/svg+xml'
test_va_page_shows_number_without_qr        // assertSee nomorVa & 'Salin'; assertDontSee 'data:image/svg+xml'
test_qris_and_ewallet_pages_show_qr         // TestWith QRIS, EW_GOPAY: assertSee 'data:image/svg+xml' & tombol
test_paid_page_shows_used_method            // assertSee 'Metode: Virtual Account BNI'; assertDontSee 'Pakai metode ini'
test_scan_page_shows_label_and_method       // assertSee label, 'Metode: DANA', tombol
```

- [ ] **Step 2: Run** `php artisan test --filter=PembayaranMetodeTest` → FAIL
- [ ] **Step 3: Ubah `show()` dan dua view** (gaya kelas yang sudah dipakai: `card`, `alert`, `btn`)
- [ ] **Step 4: Run** `php artisan test --exclude-filter ExampleTest` → PASS
- [ ] **Step 5: Cek manual** di database sementara `zakat_uji` pada port 8001 (bukan `zakat_uas`): pilih VA → nomor muncul; ganti QRIS → QR muncul; bayar → status tercatat. Hapus `zakat_uji` dan matikan server setelahnya.
- [ ] **Step 6: Commit** `feat: halaman pembayaran dengan pilihan QRIS, VA, dan e-wallet`

---

### Task 5: Terapkan ke database lokal dan dokumentasi

**Files:**
- Modify: `PANDUAN_LENGKAP_PORTAL_ZAKAT.md` (bagian 3.6 dan 8), `!wajib_baca.md` (catatan bertanggal 29 November 2026)

- [ ] **Step 1: Cadangkan** `mysqldump -uroot zakat_uas` ke `D:\semester 5\basdat\backup_db\zakat_uas-sebelum-fase2.sql` (di luar repo). Expected: file berukuran > 0.
- [ ] **Step 2: Jalankan** `php artisan migrate --force`. Expected: satu migration `DONE`; `SELECT COUNT(*) FROM zakat_uas.metode_pembayaran` = 10.
- [ ] **Step 3: Perbarui dokumentasi:** pilihan metode, tabel baru, route baru, dan perintah `php artisan migrate` untuk anggota tim.
- [ ] **Step 4: Run** `php artisan test --exclude-filter ExampleTest` → PASS
- [ ] **Step 5: Commit** `docs: metode pembayaran simulasi`
