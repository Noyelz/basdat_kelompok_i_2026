# Rancangan: 38 Gudang, Metode Pembayaran, Lupa Kata Sandi, Data Demo, 3 Data Warehouse, dan Peta 3D

Tanggal: 24 November 2026 · Status: **disetujui** (dengan tambahan uang + beras tersalur per wilayah dan harga referensi pasar)

## 1. Latar belakang dan tujuan

Tugas UAS Basis Data meminta tiga data warehouse (DW):

| DW | Fokus dari tugas | Pertanyaan manajerial yang dijawab |
| --- | --- | --- |
| DW 1 | Yayasan, waktu, jenis zakat | Panti mana menerima berapa, kapan, dari fitrah atau maal? |
| DW 2 | Daerah muzakki paling banyak memberi; muzakki, penerima, pemerataan | Daerah mana paling dermawan, ke mana zakatnya mengalir, dan daerah mana yang tertinggal? |
| DW 3 | Pembayaran, jenis zakat, waktu | Metode bayar mana yang dipakai dan paling berhasil, dan kapan puncaknya? |

Dari ketiga DW dibuat **dashboard OLAP** untuk pihak manajerial (panitia dan admin), supaya mereka bisa menyimpulkan misalnya "persebaran zakat kurang merata di Jawa Timur bagian selatan" atau "muzakki paling banyak memberi berasal dari Kota Surabaya", lalu menentukan strategi.

Supaya DW berisi dan demo ujian lancar, website Portal Zakat perlu: gudang di 38 provinsi, pilihan metode pembayaran, fitur lupa kata sandi, data demo realistis selama hampir tiga tahun, dan **peta 3D** persebaran zakat dengan tokoh berbaju adat di tiap provinsi.

**Syarat utama dari pengguna:** semua harus **mudah dipresentasikan saat ujian dan mudah ditafsirkan**. Setiap grafik dan peta harus bisa dibaca orang awam tanpa penjelasan panjang.

## 2. Sasaran, bukan sasaran, anti-sasaran

**Sasaran**
- Tiga DW berbentuk skema bintang di database terpisah `zakat_dw`, diisi lewat ETL.
- Dashboard OLAP dengan drill-down/roll-up waktu (tahun → kuartal → bulan → hari) dan wilayah (nasional → provinsi → kabupaten/kota), slice/dice, dan pivot.
- Peta 3D Three.js: diorama Indonesia, tokoh berbaju adat per provinsi, klik untuk mengangkat provinsi dan melihat kabupaten/kota.
- Website: 38 gudang dengan stok per gudang, metode bayar QRIS/VA bank/e-wallet (simulasi), lupa kata sandi lewat Kotak Surat Demo.
- Satu perintah untuk mengisi data demo yang sama di laptop setiap anggota tim.
- Dokumen pendukung presentasi: skema DW, contoh query OLAP, dan naskah demo.

**Bukan sasaran**
- Pembayaran sungguhan, payment gateway, atau pengiriman email sungguhan.
- Gudang di tiap kabupaten/kota (tetap satu gudang per provinsi).
- Peta untuk muzakki atau publik (dashboard hanya untuk panitia dan admin).
- ETL real-time atau inkremental.
- Lupa kata sandi untuk admin (admin di-reset lewat terminal).

**Anti-sasaran** (gagal walau secara teknis jalan)
- Dashboard atau peta penuh angka tanpa makna yang jelas, sehingga sulit dijelaskan saat ujian.
- Peta 3D yang patah-patah atau berat di laptop spesifikasi rendah.
- Tokoh baju adat yang keliru, stereotip, atau tidak sopan terhadap budaya daerah.
- Perubahan yang merusak alur website lama (checkout, pembayaran, distribusi, bukti) atau membuat test lama gagal.
- Data pribadi asli, `.env`, atau dump database ikut ter-commit.

## 3. Batasan

- Laragon: PHP 8.5 (`C:\laragon\bin\php\php-8.5.10-nts-Win32-vs17-x64\php.exe`), MySQL 8.0.30 dengan `root` tanpa kata sandi, database lokal `zakat_uas`. `php` di PATH adalah PHP 8.2 milik XAMPP yang tidak cocok, jadi semua perintah memakai PHP Laragon.
- Laptop spesifikasi rendah tanpa GPU NVIDIA: seeder, ETL, dan build harus selesai dalam hitungan detik sampai sekitar satu menit; peta 3D harus lancar dengan GPU terintegrasi.
- Laravel 13, Blade, CSS sendiri di `public/css/style.css` (hijau `#325c1c`, emas `#ffc933`, krem `#f9f8f0`, font Plus Jakarta Sans, judul Georgia). Tampilan baru mengikuti gaya ini.
- Aturan repo (`!wajib_baca.md`): satu commit lokal per langkah utuh, tanpa push otomatis; `.env`, dump, foto bukti, dan data pribadi tidak boleh di-commit; perubahan skema memakai migration.
- Pembayaran tetap **simulasi**. Halaman tidak boleh terlihat seperti meminta data bank atau e-wallet sungguhan.
- Akun admin dan panitia yang sudah dibuat pengguna di `zakat_uas` tidak boleh disentuh oleh seeder demo.

## 4. Pendekatan yang dipertimbangkan

**Memuat Three.js dan grafik**
- **Dipilih: npm + Vite.** Three.js dan ECharts dipasang lewat npm lalu di-build. Ini cara standar Laravel dan versinya tercatat di `package.json`. Hasil build (`public/build`) ikut di-commit supaya anggota tim tanpa Node tetap bisa membuka website.
- Tidak dipilih: file JS diletakkan manual di `public/` (versi dikelola manual dan kode sulit dipecah per modul).

**Tempat menyimpan DW**
- **Dipilih: database terpisah `zakat_dw`** dengan skema bintang dan perintah ETL. Pemisahan OLTP dan OLAP terlihat jelas, sesuai teori dan paling mudah dijelaskan ke dosen.
- Tidak dipilih: tabel `dw_*` di database yang sama (pemisahan kurang terlihat), atau hanya VIEW SQL (bukan DW sungguhan).

**Peta 3D**
- **Dipilih oleh pengguna: Three.js** dengan arah **A. Diorama warna** dan tokoh gaya **A. Ilustrasi berwarna** (lihat mockup `.superpowers/brainstorm/…/peta-3d-arah.html`).
- Tidak dipilih: pilar dengan tokoh di puncak (terlalu ramai); deck.gl/MapLibre (kurang leluasa untuk gaya diorama dan tokoh).

**Lupa kata sandi**
- **Dipilih oleh pengguna:** link reset lewat email yang ditampilkan di **Kotak Surat Demo**.
- Tidak dipilih: pertanyaan keamanan, atau OTP yang langsung muncul di layar.

## 5. Rancangan per bagian

### 5.1 Gudang di 38 provinsi dan stok per gudang

- Satu gudang per provinsi di ibu kota, total 38. Daftar provinsi mengikuti 38 nama di form registrasi (termasuk Papua Selatan, Papua Tengah, Papua Pegunungan, dan Papua Barat Daya). Gudang `SBY-PUSAT` yang sudah ada dipertahankan sebagai gudang Jawa Timur.
- Setiap gudang punya satu `wilayah_layanan` untuk provinsinya sendiri, ditambah tarif pengiriman. Panti di kabupaten/kota mana pun dalam provinsi itu dilayani gudang tersebut.
- **Hari batas checkout fitrah:** Jawa memakai nilai lama (Jatim 5; Jateng/DIY 7; Jabar/DKI/Banten 10); Sumatera, Bali, Nusa Tenggara Barat, Kalimantan, dan Sulawesi 10; Maluku, Maluku Utara, NTT, dan Papua 14. *(keputusan saya)*
- **Stok per gudang** adalah perubahan perilaku inti:
  - Checkout fitrah hanya memakai lot yang masuk lewat pembelian di gudang provinsi panti tujuan (FIFO di dalam gudang itu).
  - Katalog yang ditampilkan ke muzakki dan pengecekan "stok cukup" dihitung per gudang panti yang dipilih. Pilihan beras ikut berubah saat panti berganti.
  - `katalog_beras.stock` tetap ada sebagai total nasional untuk kompatibilitas. Angka yang menentukan boleh atau tidaknya checkout adalah stok tersedia per gudang: sisa lot di gudang itu dikurangi reservasi aktif atas lot-lot tersebut.
  - Distribusi, keberangkatan truk, koreksi stok, dan laporan tetap berjalan; laporan stok bisa dilihat per gudang.
- Validasi pendaftaran panti oleh panitia: wilayah yang dipilih harus sesuai provinsi panti (aturan lama tetap berlaku).

### 5.2 Metode pembayaran (simulasi)

- Tabel referensi baru `metode_pembayaran`: `kode`, `kanal` (`qris` / `va_bank` / `ewallet`), `nama`, `is_active`.
  - QRIS
  - VA: BSI, BRI, BNI, Mandiri, BCA
  - E-wallet: GoPay, OVO, DANA, ShopeePay
- `transaksi_zakat` mendapat FK `metode_pembayaran_id` (nullable sampai dibayar). Kolom lama `metode_pembayaran` diisi kode metode supaya tetap konsisten. *(keputusan saya)*
- Alur: checkout tetap membuat pesanan `pending`. Di halaman pembayaran muzakki memilih kanal dan penyedia, dan boleh berganti sebelum membayar.
  - **QRIS:** QR dan halaman scan publik seperti sekarang.
  - **VA:** nomor VA dummy yang tetap untuk pesanan itu (prefiks penyedia + kode transaksi), dengan tombol salin.
  - **E-wallet:** QR/tautan simulasi ke halaman scan dengan logo teks penyedia.
  - Semua kanal diakhiri tombol "Saya sudah bayar (simulasi)" dan memakai aturan lama: token, batas 30 menit, kunci baris, dan tidak bisa membayar dua kali.
- Setiap halaman pembayaran menampilkan label jelas: **"Simulasi — tidak ada uang yang ditransfer"**. Tidak ada input nomor kartu, PIN, atau rekening.
- Metode yang dipakai tercatat saat pembayaran berhasil. Untuk pesanan batal atau kedaluwarsa, metode terakhir yang dipilih (kalau ada) tetap tersimpan sebagai bahan analisis DW 3.

### 5.3 Lupa kata sandi dan Kotak Surat Demo

- Berlaku untuk role `pemberi` (muzakki), `pj` (PJ panti), dan `panitia` yang aktif. Admin tidak bisa: kalau email admin dimasukkan, tampil pesan umum yang sama tetapi tidak ada link yang dibuat.
- Alur: link "Lupa kata sandi?" di halaman login → isi email → pesan umum "Jika email terdaftar, link reset telah dikirim" (tidak membocorkan email mana yang terdaftar) → link muncul di **Kotak Surat Demo** → buka link → isi kata sandi baru dua kali → kembali ke login.
- Token acak disimpan dalam bentuk hash, berlaku 60 menit, sekali pakai, dan dibatasi frekuensi permintaannya. Tabel token dibuat lewat migration baru, karena tabel bawaan Laravel sudah dihapus tim.
- Aturan kata sandi baru sama dengan registrasi (minimal 10 karakter, huruf dan angka). Panitia yang masih wajib ganti kata sandi tetap mengikuti alur lama setelah login.
- Reset tercatat di `audit_log`.
- **Kotak Surat Demo:** email keluar disimpan di tabel `kotak_surat_demo` (penerima, subjek, isi, waktu) dan ditampilkan di `/kotak-surat-demo`. Halaman ini hanya aktif bila `DEMO_MAILBOX=true` di `.env`, dan secara bawaan mati di luar lingkungan lokal. Halaman memberi peringatan bahwa fitur ini khusus demo. Nantinya cukup diganti ke pengirim email sungguhan.

### 5.4 Data demo

- Seeder terpisah `DemoSeeder`, dijalankan manual dengan `php artisan db:seed --class=DemoSeeder`. Tidak ikut `migrate --seed` biasa.
- **Deterministik** (seed acak tetap), sehingga semua anggota tim mendapat data yang persis sama dan angka di slide presentasi tetap cocok.
- Seeder menolak jalan kedua kali kalau data demo sudah ada. Ada perintah `app:demo-reset` untuk menghapus data demo saja tanpa menyentuh akun admin atau panitia buatan pengguna.
- **Isi data:**
  - 3 akun panitia demo.
  - Sekitar 200 panti beserta PJ-nya, tersebar ke kabupaten/kota di 38 provinsi secara tidak merata. Kota besar padat; sebagian kabupaten sengaja tanpa panti atau sepi.
  - Sekitar 1.200 muzakki dengan domisili tersebar tidak merata (Jawa paling banyak).
  - Vendor beras lokal di tiap provinsi, 3–5 jenis beras, dan pembelian/lot beras per gudang sepanjang periode.
  - Riwayat harga emas bulanan.
  - Sekitar 5.000 transaksi dari Januari 2024 sampai November 2026, menumpuk di Ramadan (Idulfitri 10 April 2024, 31 Maret 2025, 20 Maret 2026). Campuran fitrah dan maal (fitrah dominan saat Ramadan, maal lebih tersebar), dan campuran metode QRIS/VA/e-wallet yang bergeser antar tahun (e-wallet naik) supaya tren DW 3 terlihat. Sekitar 10–15% batal atau kedaluwarsa.
- Data **mengikuti aturan bisnis**:
  - Transaksi lama sudah tersalur lengkap (reservasi → perjalanan → keberangkatan → mutasi stok → dua bukti → `penyaluran`).
  - Transaksi bulan terakhir masih di berbagai tahap.
  - Foto bukti memakai satu gambar placeholder netral.
  - Jarak gudang ke panti dibuat masuk akal per kabupaten/kota.
- **Harga mengikuti referensi pasar sungguhan** (dicek 24 November 2026; sumber dicatat di `docs/DEMO_AKUN.md`):
  - **Emas** (acuan harga Logam Mulia/Antam per gram, satu baris per bulan, dengan variasi harian kecil): sekitar Rp1,13 jt (Jan 2024) → sekitar Rp1,5 jt (akhir 2024) → Rp1,705 jt (Feb 2025) → Rp1,93 jt (Mei–Agu 2025) → Rp2,34 jt (Nov 2025) → Rp2,488 jt (1 Jan 2026) → puncak Rp3,168 jt (29 Jan 2026) → Rp2,918 jt (17 Feb 2026) → Rp2,507 jt (24 Nov 2026). Titik 2024 yang tidak punya tanggal pasti diinterpolasi. Sumber harga di data demo diberi label "Referensi Logam Mulia (data demo)". Setelah demo, sinkron harian bawaan aplikasi (harga emas dunia + kurs) tetap berjalan seperti biasa. *(keputusan saya)*
  - **Beras**: harga **beli dari vendor** mengikuti harga tingkat penggilingan BPS, lalu aplikasi menambah keuntungan 5% sehingga harga jual mendekati HET (Kepbadan Bapanas 299/2025):
    - Medium: harga beli sekitar Rp12.100–14.100 (2024), Rp12.500–13.600 (2025), sekitar Rp12.800–13.200 (2026).
    - Premium: sekitar Rp1.500–2.000 di atas medium (sekitar Rp14.500–15.000 pada 2026).
    - **Zona HET**: Zona 1 (Jawa, Lampung, Sumsel, Bali, NTB, Sulawesi) memakai harga dasar; Zona 2 (Sumatera lainnya, NTT, Kalimantan) +Rp500; Zona 3 (Maluku, Papua) sekitar +Rp1.800–2.000, mengikuti selisih HET antarzona (medium Rp13.500 / Rp14.000 / Rp15.500; premium Rp14.900 / Rp15.400 / Rp15.800).
    - Setiap vendor dan lot punya variasi acak kecil (±3%), sehingga FIFO antarlot terlihat nyata.
- Semua akun demo memakai email `@demo.test`, NIK palsu, dan satu kata sandi demo yang dicatat di `docs/DEMO_AKUN.md` beserta daftar akun contoh per role. File itu boleh di-commit karena datanya fiktif.
- Target waktu jalan: di bawah satu menit di laptop pengguna (insert berkelompok, tanpa memanggil controller satu per satu).

### 5.5 Tiga data warehouse (`zakat_dw`)

- Koneksi Laravel kedua `dw` ke database MySQL `zakat_dw`, dengan tabel dibuat lewat migration khusus koneksi itu.
- **ETL:** perintah `php artisan app:etl-dw` melakukan *full refresh*: kosongkan, lalu isi ulang dimensi dan fakta dari `zakat_uas`. Bisa dijalankan dari terminal atau tombol "Perbarui data" di dashboard. Setiap jalan dicatat di `etl_log` (waktu mulai/selesai, jumlah baris per tabel). Full refresh dipilih karena paling mudah dijelaskan dan cepat untuk sekitar 5.000 transaksi.
- **Dimensi bersama:**
  - `dim_waktu`: satu baris per tanggal, dengan hari, minggu, bulan, nama bulan, kuartal, tahun, `is_ramadan`, dan hari menuju Idulfitri.
  - `dim_lokasi`: kabupaten/kota → provinsi → pulau/kelompok wilayah, dengan kode yang cocok dengan berkas peta.
  - `dim_jenis_zakat`: fitrah, maal.
  - `dim_yayasan`: panti, lokasi, dan mustahik layak.
  - `dim_muzakki`: ID samaran, gender, kelompok umur, lokasi. Tanpa nama, NIK, atau email.
  - `dim_metode_pembayaran`: kanal → penyedia.
  - `dim_status_pembayaran`.
- **DW 1 – `fakta_penyaluran`:** satu baris per transaksi yang sudah dibayar.
  - Dimensi: yayasan, waktu (tanggal bayar), jenis zakat, lokasi panti.
  - Ukuran: nominal (Rp), beras (kg), jumlah jiwa, status salur (selesai/belum), dan lama hari sampai selesai.
- **DW 2 – `fakta_aliran_zakat`** dan **`fakta_pemerataan`:**
  - `fakta_aliran_zakat`: satu baris per transaksi yang sudah dibayar. Dimensi: muzakki, lokasi muzakki, lokasi panti, yayasan, waktu, jenis zakat. Ukuran: nominal dan kg. Dari sini didapat daerah pemberi terbanyak dan arus antardaerah.
  - `fakta_pemerataan`: satu baris per kabupaten/kota × bulan × jenis zakat. Isinya mustahik layak, **uang**: nilai zakat diterima (Rp) dan nilai yang sudah tersalurkan (Rp); **beras**: beras diterima (kg) dan beras yang sudah tersalurkan (kg); Rp per mustahik, kg per mustahik, rata-rata provinsi, **indeks pemerataan** (Rp per mustahik kabupaten/kota ÷ rata-rata provinsi × 100, ditampilkan maksimum 100), dan kategori warna.
  - Kategori warna (dipakai peta dan grafik): ≥75 hijau tua "sangat terjangkau", 50–74 hijau "cukup", 25–49 kuning "kurang", 1–24 oranye "sangat kurang", 0 abu-abu "belum tersentuh". Kabupaten/kota yang **tidak punya panti terdaftar** diberi tanda terpisah (abu-abu bergaris), karena masalahnya berbeda: belum ada mitra, bukan belum disalurkan.
  - Angka besar di panel peta adalah **cakupan**: berapa kabupaten/kota yang sudah menerima dari total kabupaten/kota yang punya panti.
- **DW 3 – `fakta_pembayaran`:** satu baris per transaksi (semua status).
  - Dimensi: metode pembayaran, jenis zakat, waktu (tanggal dibuat), status.
  - Ukuran: nominal, berhasil (0/1), menit sampai dibayar.
- **Definisi ukuran yang dipakai di semua DW:**
  - `nilai_zakat_rp`: fitrah = `total_nominal − biaya_admin_snapshot − ongkir_snapshot` (nilai berasnya saja); maal = `total_nominal`.
  - `total_dibayar_rp` (termasuk admin dan ongkir) disimpan terpisah untuk DW 3.
  - Grafik "zakat terkumpul" dan pemerataan memakai `nilai_zakat_rp`.
- **Tanggal acuan:** DW 1 dan DW 2 memakai tanggal **dibayar** (`paid_at` dalam WIB), dan pemerataan menghitung zakat yang sudah dibayar untuk panti (tidak harus sudah selesai disalurkan). Status "sudah selesai disalurkan" ditampilkan sebagai ukuran terpisah. DW 3 memakai tanggal pesanan dibuat.
- **Mustahik layak** di pemerataan memakai nilai terbaru per panti saat ETL dijalankan (angka stok, bukan aliran), sehingga Rp per mustahik untuk rentang waktu apa pun = total diterima dalam rentang itu ÷ mustahik layak.
- Kunci dimensi memakai *surrogate key*. Kode asli disimpan sebagai *natural key*.
- **Uji konsistensi:** total nominal dan kg di fakta harus sama dengan total di database website untuk filter yang sama.

### 5.6 Dashboard OLAP (`/analitik`)

- Bisa dibuka panitia dan admin (`role:panitia,admin`). Menu "Analitik" ditambahkan di layout panitia dan admin.
- Halaman bertab: **Ringkasan**, **DW 1 Penyaluran**, **DW 2 Muzakki & Pemerataan** (berisi Peta 3D), **DW 3 Pembayaran**.
- Kontrol yang sama di semua tab:
  - remah waktu Semua → Tahun → Kuartal → Bulan → Hari (klik untuk drill-down, klik remah untuk roll-up)
  - remah wilayah Nasional → Provinsi → Kab/Kota
  - filter (slice/dice) jenis zakat dan kanal pembayaran
  - tabel pivot dengan pilihan baris dan kolom
- **Kemudahan tafsir:**
  - Setiap grafik punya judul berupa kesimpulan, bukan hanya nama data.
  - Setiap grafik punya satu kalimat "Artinya: …" yang dihitung otomatis, misalnya "Kota Surabaya menyumbang 18% zakat Jawa Timur; 7 kabupaten belum tersentuh."
  - Panel kecil "Operasi OLAP" menjelaskan roll-up, drill-down, slice, dice, dan pivot sambil menandai operasi yang sedang dipakai, sebagai alat bantu presentasi.
- Grafik memakai ECharts dengan palet website. Dashboard **hanya membaca `zakat_dw`**.

### 5.7 Peta 3D (Three.js)

- **Data batas wilayah:** batas kabupaten/kota dari sumber data terbuka yang lisensinya mengizinkan pemakaian (dicatat di dokumen). Diproses sekali di tahap pengembangan menjadi:
  - `public/geo/provinsi.json`: 38 provinsi, digabung dari kabupaten/kota sesuai pemetaan kita, sehingga provinsi pemekaran Papua 2022 tetap benar.
  - `public/geo/kabkota/<kode-provinsi>.json`: dimuat hanya saat provinsi itu diklik.
  - Geometri disederhanakan. Nama dinormalkan agar cocok dengan nama di form registrasi dan `dim_lokasi`.
- **Tampilan awal (Diorama A):** peta Indonesia miring seperti maket, provinsi diekstrusi tipis, dan warna hijau bertingkat menurut total zakat pada filter yang aktif. Laut berwarna lembut dan latar krem. **38 tokoh berbaju adat** berdiri di tengah provinsinya sebagai sprite yang selalu menghadap kamera. Arahkan kursor untuk melihat ringkasan provinsi; zoom dan putar dibatasi supaya tidak "tersesat".
- **Klik provinsi atau tokoh:** kamera bergerak halus, provinsi **terangkat**, lalu terbelah menjadi kabupaten/kota yang diwarnai menurut indeks pemerataan. Lokasi gudang ditandai, panel samping menampilkan cakupan, daftar teratas, dan daftar yang belum tersentuh, lalu tombol "Kembali ke Indonesia".
- **Uang dan beras selalu tampil berdampingan** di tiap provinsi dan kabupaten/kota (panel samping dan tooltip):
  - **Uang:** nilai zakat terkumpul dan yang sudah tersalurkan (Rp), beserta persentase tersalurkan.
  - **Beras:** beras terkumpul dan yang sudah tersalurkan (kg/ton), beserta persentase tersalurkan.
  - Tombol **"Warnai berdasarkan: Uang | Beras"** mengganti dasar warna peta: pemerataan nilai Rp per mustahik, atau pemerataan kg beras per mustahik (khusus fitrah).
- Filter waktu dan jenis zakat dashboard langsung mengubah warna peta.
- **Tokoh (Ilustrasi A):** 38 ilustrasi SVG bergaya seragam (seperti mockup, dirapikan), memakai pakaian adat **resmi atau upacara** tiap provinsi. Tabel referensi provinsi → nama pakaian adat → ciri visual disimpan di repo dan **diperiksa tim** sebelum final. Hindari stereotip; untuk Papua gunakan pakaian dengan noken dan hiasan kepala, bukan koteka.
- **Kinerja:** target lancar (sekitar 30 fps atau lebih) di GPU terintegrasi. Satu mesh per provinsi, kabupaten/kota dimuat saat dibutuhkan, tanpa bayangan berat. Kalau WebGL tidak tersedia, tampil peta 2D berwarna yang sama.

### 5.8 Bahan presentasi

- `docs/DW_PANDUAN.md` berisi:
  - diagram skema bintang (Mermaid) ketiga DW
  - alur ETL
  - definisi tiap ukuran dan indeks pemerataan
  - contoh query SQL OLAP (roll-up, drill-down, slice, dice, pivot) per DW
  - **naskah demo sekitar 10 menit**: login panitia → dashboard → klik Jawa Timur → temukan daerah tertinggal → usulan strategi
- `docs/DEMO_AKUN.md`: akun demo per role dan cara reset data demo.

## 6. Urutan pengerjaan

Setiap fase diakhiri satu commit lokal (atau lebih) dan test yang lulus:

1. 38 gudang dan stok per gudang.
2. Metode pembayaran.
3. Lupa kata sandi dan Kotak Surat Demo.
4. Data demo dan `app:demo-reset`.
5. `zakat_dw`, ETL, dan uji konsistensi.
6. Dashboard OLAP.
7. Peta 3D dan 38 tokoh.
8. Dokumen presentasi.

## 7. Pengujian

- Test lama (`FitrahCheckoutControllerTest`, `MaalCheckoutControllerTest`, dan lainnya) tetap lulus; kalau perlu, disesuaikan dengan stok per gudang tanpa mengubah maksudnya.
- Test baru:
  - checkout fitrah hanya memakai lot dari gudang panti
  - pilih/ganti metode dan bayar sekali
  - lupa kata sandi (alur sukses, token kedaluwarsa atau sudah dipakai, admin tidak mendapat link, pesan umum)
  - Kotak Surat Demo mati saat `DEMO_MAILBOX=false`
  - ETL: total fakta = total sumber
  - akses `/analitik` hanya untuk panitia dan admin
- Pemeriksaan manual: alur demo dari awal sampai akhir di browser, serta peta 3D di laptop pengguna.

## 8. Keputusan yang saya ambil (silakan dikoreksi)

- Hari batas checkout fitrah untuk provinsi di luar Jawa (10 atau 14 hari).
- Tabel `metode_pembayaran` dengan FK, sambil tetap mengisi kolom lama.
- Metode dipilih di halaman pembayaran, bukan di form checkout.
- Seeder demo terpisah dan deterministik, ditambah perintah `app:demo-reset`.
- ETL full refresh dengan tombol "Perbarui data".
- Indeks pemerataan dibandingkan dengan rata-rata provinsi, dan kabupaten/kota tanpa panti diberi tanda terpisah.
- ECharts untuk grafik; hasil build Vite ikut di-commit, sehingga baris `/public/build` dihapus dari `.gitignore`.
- Dashboard bisa dibuka panitia dan admin.
- Panitia tetap **nasional**: satu akun panitia bisa mengelola semua gudang, seperti sekarang.
- Definisi `nilai_zakat_rp`, tanggal acuan per DW, dan mustahik layak terbaru (bagian 5.5).
- Tabel referensi pakaian adat dibuat dulu dan diberikan ke tim untuk diperiksa. Ilustrasi 38 tokoh baru difinalkan setelah tabel itu disetujui, sementara bagian lain tetap jalan.

## 9. Diserahkan ke pembangun

- Pemilihan sumber data batas wilayah, setelah lisensinya dicek, dan detail penyederhanaan geometri.
- Struktur controller, service, dan komponen JS.
- Bentuk persis grafik di tiap tab, selama judulnya berupa kesimpulan dan ada kalimat "Artinya".
- Detail visual tiap tokoh, selama mengikuti tabel referensi yang diperiksa tim.
