# Fase 3 – Lupa Kata Sandi dan Kotak Surat Demo Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Muzakki, PJ panti, dan panitia dapat mengganti kata sandi yang terlupa lewat link reset yang tampil di Kotak Surat Demo.

**Architecture:** Token acak disimpan sebagai hash di tabel baru `token_reset_sandi` (satu per akun), dan "email" disimpan di tabel `kotak_surat_demo`. Aturan token dipusatkan di `App\Support\ResetSandi`. Seluruh fitur menyala hanya bila `DEMO_MAILBOX=true` dan aplikasi bukan production.

**Tech Stack:** Laravel 13, PHP 8.5 (Laragon), MySQL 8 (dev) / SQLite in-memory (test), Blade, PHPUnit 12.

**Spec:** `docs/superpowers/specs/2026-11-24-dw-peta-3d-design.md` (bagian 5.3)

## Global Constraints

- Perintah memakai PHP Laragon: `& "C:\laragon\bin\php\php-8.5.10-nts-Win32-vs17-x64\php.exe" artisan …` (disingkat `php artisan …`). `php` di PATH tidak boleh dipakai.
- Test: `php artisan test --exclude-filter ExampleTest` harus lulus semua.
- Branch `fase3-lupa-kata-sandi`, dibuat dari `fase2-metode-pembayaran`. Satu commit per task, diakhiri `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`. Tidak ada push atau merge.
- Berlaku untuk role `pemberi`, `pj`, dan `panitia` yang aktif. **Admin tidak bisa** (reset lewat terminal).
- Token: 64 karakter acak, disimpan hanya sebagai SHA-256, berlaku **60 menit**, **sekali pakai**; permintaan baru membatalkan link lama.
- Kata sandi baru: minimal 10 karakter berisi huruf dan angka, diketik dua kali (sama dengan registrasi). `must_change_password` tidak diubah.
- Link dibentuk dari `config('app.url')`, **bukan** dari host permintaan (aplikasi memakai `trustProxies('*')`).
- Batas frekuensi: `throttle:5,1,lupa-sandi` untuk kirim link dan `throttle:5,1,reset-sandi` untuk simpan kata sandi (prefiks sendiri agar tidak berbagi kuota dengan login).
- Fitur aktif = `config('demo.mailbox')` true **dan** bukan production. Kalau tidak aktif: semua route lupa sandi dan kotak surat menjawab 404 dan link di halaman login tidak tampil. Nilai bawaan kode `false`.
- Teks persis:
  - `Jika email terdaftar, link reset telah dikirim.`
  - `Link reset tidak berlaku atau sudah kedaluwarsa. Minta link baru.`
  - `Kata sandi berhasil diganti. Silakan masuk dengan kata sandi baru.`
  - `Khusus demo: halaman ini menggantikan email. Siapa pun yang membuka halaman ini bisa memakai link reset di dalamnya.`
  - Subjek surat: `Reset kata sandi Portal Zakat`

## Review Focus

1. **Header host palsu** (`X-Forwarded-Host`) saat meminta link: link tetap memakai `APP_URL`. → Task 1.
2. **Email tak terdaftar, akun nonaktif, atau admin:** jawaban identik dengan akun sah, tanpa token dan tanpa surat. → Task 1.
3. **Akun dinonaktifkan atau menjadi admin setelah link dikirim:** link ditolak. → Task 2.
4. **Link lama setelah meminta link baru, atau form dikirim dua kali:** hanya yang sah berlaku sekali. → Task 2.
5. **Fitur dimatikan:** tidak ada jalan membaca kotak surat atau membuat token. → Task 3.

---

### Task 1: Meminta link reset

**Files:**
- Create: `config/demo.php`, `database/migrations/2026_11_29_000002_create_reset_sandi_tables.php`, `app/Support/ResetSandi.php`, `app/Http/Controllers/PasswordResetController.php`, `resources/views/auth/forgot-password.blade.php`
- Modify: `routes/web.php` (grup `guest`), `.env.example` (`DEMO_MAILBOX=true` beserta komentar "khusus demo lokal")
- Test: `tests/Feature/LupaKataSandiTest.php`

**Interfaces:**
- Produces: `config('demo.mailbox')` = `(bool) env('DEMO_MAILBOX', false)`.
- Produces: tabel `token_reset_sandi` (`id`, `user_id` FK unique cascadeOnDelete, `token_hash` string(64) unique, `expired_at` timestamp, `created_at`) dan `kotak_surat_demo` (`id`, `penerima` string(191), `subjek` string(150), `isi` text, `tautan` string(500), `created_at`).
- Produces: `ResetSandi::aktif(): bool`; `ResetSandi::bolehReset(User $user): bool` (aktif dan role `pemberi`/`pj`/`panitia`); `ResetSandi::buatToken(User $user): string` (mengganti token lama akun itu).
- Produces: `PasswordResetController::showRequest(): View`, `sendLink(Request): RedirectResponse`; route `GET /lupa-kata-sandi` (`password.request`), `POST /lupa-kata-sandi` (`password.email`). Kedua method `abort_unless(ResetSandi::aktif(), 404)`.
- Tautan surat: `rtrim(config('app.url'), '/').route('password.reset', $token, absolute: false)`. Route `password.reset` didaftarkan di task ini (method diisi Task 2).

- [ ] **Step 1: Tulis test yang gagal** (`setUp`: `config(['demo.mailbox' => true, 'app.url' => 'http://portal.test'])`)

```php
#[TestWith(['pemberi'])] #[TestWith(['pj'])] #[TestWith(['panitia'])]
test_active_account_receives_reset_link
  // POST → redirect back, session success = pesan generik
  // token_reset_sandi 1 baris; token_hash = sha256(token di akhir tautan surat); expired_at = now()+60 menit
  // kotak_surat_demo 1 baris: penerima = email, subjek persis, tautan diawali 'http://portal.test/reset-kata-sandi/'
#[TestWith(['unknown'])] #[TestWith(['inactive'])] #[TestWith(['admin'])]
test_ineligible_email_gets_same_answer_without_link   // pesan sama, kedua tabel kosong
test_new_request_replaces_previous_token              // 2x minta → token_reset_sandi tetap 1 baris, hash berbeda
test_link_ignores_spoofed_host_header                 // POST dengan header X-Forwarded-Host: jahat.test → tautan tetap 'http://portal.test/…', tidak mengandung 'jahat.test'
test_request_is_rate_limited                          // POST ke-6 dalam 1 menit → 429
```

- [ ] **Step 2: Run** `php artisan test --filter=LupaKataSandiTest` → FAIL
- [ ] **Step 3: Implementasikan config, migration, `ResetSandi`, controller, route, dan view** (view bergaya `auth/change-password.blade.php`; menampilkan pesan sukses, tautan ke `/kotak-surat-demo`, dan tautan kembali ke login)
- [ ] **Step 4: Run** `php artisan test --exclude-filter ExampleTest` → PASS
- [ ] **Step 5: Commit** `feat: permintaan link reset kata sandi`

---

### Task 2: Mengganti kata sandi dengan link

**Files:**
- Create: `resources/views/auth/reset-password.blade.php`
- Modify: `app/Support/ResetSandi.php`, `app/Http/Controllers/PasswordResetController.php`, `routes/web.php`
- Test: `tests/Feature/LupaKataSandiTest.php`

**Interfaces:**
- Produces: `ResetSandi::pakai(string $token, string $passwordBaru, ?string $ip): bool`. Dalam satu transaksi dengan baris token terkunci: sah bila hash cocok, belum lewat `expired_at`, dan `bolehReset(user)`; lalu simpan `pass_hash`, hapus baris token, catat `audit_log` (`aksi` `akun.sandi_direset`, `jenis_objek` `user`, `objek_id` & `actor_user_id` = id user, `detail.role`). `false` bila tidak sah.
- Produces: `ResetSandi::akunUntukToken(string $token): ?User` (aturan sah yang sama, tanpa mengubah apa pun).
- Produces: `showReset(string $token)`, `reset(Request, string $token)`; route `GET /reset-kata-sandi/{token}` (`password.reset`), `POST /reset-kata-sandi/{token}` (`password.update`), grup `guest`, `{token}` `[A-Za-z0-9]{64}`.
- Token tidak sah (GET atau POST) → redirect `password.request` dengan error `token`. Sukses → redirect `login` dengan session `success`. Halaman reset mengirim header `Cache-Control: private, no-store` dan `Referrer-Policy: no-referrer`.

- [ ] **Step 1: Tulis test yang gagal**

```php
test_valid_link_changes_password_once
  // GET → 200; POST 'SandiBaru123' → redirect login + success; Hash::check benar; sandi lama tidak berlaku; token terhapus; audit_log 1 baris
  // POST kedua dengan token sama → redirect password.request, error token, kata sandi tidak berubah lagi
test_expired_link_is_rejected                       // travel 61 menit → error; sandi tetap
test_previous_link_is_rejected_after_new_request
#[TestWith([['is_active' => false]])] #[TestWith([['role' => 'admin']])]
test_link_rejected_when_account_no_longer_eligible
#[TestWith(['pendek1', 'pendek1'])] #[TestWith(['tanpaangkaaa', 'tanpaangkaaa'])] #[TestWith(['SandiBaru123', 'SandiLain123'])]
test_weak_or_mismatched_password_is_rejected        // errors password; token masih ada
test_panitia_keeps_forced_change_flag               // must_change_password true tetap true
```

- [ ] **Step 2: Run** `php artisan test --filter=LupaKataSandiTest` → FAIL
- [ ] **Step 3: Implementasikan** (validasi: `['required', 'confirmed', Password::min(10)->letters()->numbers()]`)
- [ ] **Step 4: Run** `php artisan test --exclude-filter ExampleTest` → PASS
- [ ] **Step 5: Commit** `feat: ganti kata sandi lewat link reset`

---

### Task 3: Kotak Surat Demo dan tautan di halaman login

**Files:**
- Create: `app/Http/Controllers/DemoMailboxController.php`, `resources/views/kotak-surat-demo.blade.php`
- Modify: `routes/web.php` (di luar grup `guest` dan `auth`), `resources/views/auth/login.blade.php`
- Test: `tests/Feature/LupaKataSandiTest.php`

**Interfaces:**
- Produces: `DemoMailboxController::index()`, route `GET /kotak-surat-demo` (`kotak-surat.index`), `abort_unless(ResetSandi::aktif(), 404)`; menampilkan 50 surat terbaru (waktu WIB, penerima, subjek, isi di-escape, tombol "Buka link reset"), teks peringatan, header `Cache-Control: private, no-store`.
- Halaman login: tautan `Lupa kata sandi?` (hanya bila aktif) dan blok pesan `session('success')`.

- [ ] **Step 1: Tulis test yang gagal**

```php
test_mailbox_lists_messages_with_warning           // assertSee peringatan, email penerima, tautan
test_login_page_shows_forgot_link_when_enabled
test_everything_is_hidden_when_disabled
  // config demo.mailbox=false: GET password.request, POST password.email, GET password.reset, POST password.update, GET kotak-surat.index → 404
  // login tidak memuat 'Lupa kata sandi?'; tidak ada token/surat dibuat
test_production_disables_the_feature_even_if_flag_is_on   // app()->detectEnvironment(fn () => 'production') → kotak surat 404
```

- [ ] **Step 2: Run** `php artisan test --filter=LupaKataSandiTest` → FAIL
- [ ] **Step 3: Implementasikan controller, view, route, dan perubahan login**
- [ ] **Step 4: Run** `php artisan test --exclude-filter ExampleTest` → PASS
- [ ] **Step 5: Cek manual** di database sementara `zakat_uji` pada port 8001 dengan `DEMO_MAILBOX=true`: minta link → buka kotak surat → ganti sandi → login. Hapus `zakat_uji` dan matikan server setelahnya.
- [ ] **Step 6: Commit** `feat: Kotak Surat Demo dan tautan lupa kata sandi`

---

### Task 4: Terapkan ke database lokal dan dokumentasi

**Files:**
- Modify: `.env` lokal (tambah `DEMO_MAILBOX=true`; tidak di-commit), `PANDUAN_LENGKAP_PORTAL_ZAKAT.md` (bagian 3.2 dan 8), `!wajib_baca.md`

- [ ] **Step 1: Cadangkan** `zakat_uas` ke `D:\semester 5\basdat\backup_db\zakat_uas-sebelum-fase3.sql`. Expected: ukuran > 0.
- [ ] **Step 2: Jalankan** `php artisan migrate --force` → satu migration `DONE`.
- [ ] **Step 3: Tambahkan** `DEMO_MAILBOX=true` ke `.env`.
- [ ] **Step 4: Dokumentasikan** alur lupa kata sandi, Kotak Surat Demo (khusus demo, jangan dinyalakan di server publik), route baru, dan cara reset admin lewat `php artisan tinker`.
- [ ] **Step 5: Run** `php artisan test --exclude-filter ExampleTest` → PASS
- [ ] **Step 6: Commit** `docs: lupa kata sandi dan Kotak Surat Demo`
