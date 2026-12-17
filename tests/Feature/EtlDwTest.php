<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\EtlDw;
use App\Support\OlapDw;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\BuatDataGudang;
use Tests\TestCase;

class EtlDwTest extends TestCase
{
    use BuatDataGudang;
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('migrate', ['--database' => 'dw', '--path' => 'database/migrations/dw', '--force' => true]);
    }

    public function test_fact_totals_equal_website_totals_and_fitrah_is_kept_in_kg(): void
    {
        $this->seedProvinsi();
        $surabaya = $this->buatPanti('Jawa Timur', 'Kota Surabaya', ['jumlah_mustahik_layak' => 10]);
        $gresik = $this->buatPanti('Jawa Timur', 'Kab. Gresik', ['jumlah_mustahik_layak' => 10]);
        $this->bayar($surabaya, 'mal', '900000.00', '2026-03-10 05:00:00', 'selesai');
        $fitrah = $this->bayar($gresik, 'fitrah', '60000.00', '2026-03-12 05:00:00', 'selesai', ['biaya_admin_snapshot' => '1000.00', 'ongkir_snapshot' => '9000.00']);
        DB::table('transaksi_fitrah')->insert(['transaksi_id' => $fitrah, 'katalog_beras_id' => $this->buatKatalog(), 'nama_beras_snapshot' => 'Medium', 'harga_per_kg_snapshot' => 13000, 'jumlah_jiwa' => 2, 'total_beras_kg' => '5.00', 'total_biaya_fitrah' => 50000]);
        $this->bayar($surabaya, 'mal', '5000000.00', '2026-03-13 05:00:00', 'menunggu_alokasi', ['status_pembayaran' => 'cancelled', 'paid_at' => null, 'created_at' => '2026-03-13 05:00:00']);

        $this->artisan('app:etl-dw')->assertSuccessful();
        $dw = DB::connection('dw');

        // DW 1: hanya yang dibayar; fitrah = nilai beras saja (60.000 − 1.000 − 9.000).
        $this->assertSame(2, $dw->table('fakta_penyaluran')->count());
        $this->assertEquals(950000, $dw->table('fakta_penyaluran')->sum('nilai_zakat_rp'));
        $this->assertEquals(5, $dw->table('fakta_penyaluran')->sum('beras_kg'));
        // DW 3: semua pesanan termasuk yang batal.
        $this->assertSame(3, $dw->table('fakta_pembayaran')->count());
        $this->assertSame(2, $dw->table('fakta_pembayaran')->where('is_berhasil', true)->count());
        // Pemerataan: total sama dengan fakta penyaluran, semua kab/kota masuk dim_lokasi.
        $this->assertEquals(950000, $dw->table('fakta_pemerataan')->sum('uang_diterima_rp'));
        $this->assertEquals(5, $dw->table('fakta_pemerataan')->sum('beras_diterima_kg'));
        $wilayah = collect(require database_path('data/wilayah.php'))->flatten()->count();
        $this->assertSame($wilayah, $dw->table('dim_lokasi')->count());
        // Tanggal memakai WIB: 2026-03-10 05:00 UTC = 10 Maret WIB.
        $this->assertTrue($dw->table('fakta_penyaluran')->where('waktu_key', 20260310)->exists());
        $this->assertSame('berhasil', $dw->table('etl_log')->latest('id')->value('status'));
    }

    public function test_etl_is_a_full_refresh_without_duplicates(): void
    {
        $this->seedProvinsi();
        $panti = $this->buatPanti('Jawa Timur', 'Kota Surabaya', ['jumlah_mustahik_layak' => 10]);
        $this->bayar($panti, 'mal', '900000.00', '2026-03-10 05:00:00', 'selesai');

        $this->artisan('app:etl-dw')->assertSuccessful();
        $this->artisan('app:etl-dw')->assertSuccessful();

        $this->assertSame(1, DB::connection('dw')->table('fakta_penyaluran')->count());
        $this->assertSame(2, DB::connection('dw')->table('etl_log')->count());
    }

    public function test_failed_etl_keeps_old_data_and_logs_failure(): void
    {
        $this->seedProvinsi();
        $panti = $this->buatPanti('Jawa Timur', 'Kota Surabaya', ['jumlah_mustahik_layak' => 10]);
        $this->bayar($panti, 'mal', '900000.00', '2026-03-10 05:00:00', 'selesai');
        $this->artisan('app:etl-dw')->assertSuccessful();
        $dw = DB::connection('dw');
        $sebelum = $dw->table('fakta_penyaluran')->count();

        $this->app->bind(EtlDw::class, fn () => new class extends EtlDw
        {
            protected function dimensi(): void
            {
                throw new \RuntimeException('uji gagal');
            }
        });
        $this->artisan('app:etl-dw')->assertFailed();

        $this->assertSame($sebelum, $dw->table('fakta_penyaluran')->count());
        $this->assertGreaterThan(0, $dw->table('dim_lokasi')->count());
        $this->assertSame('gagal', $dw->table('etl_log')->latest('id')->value('status'));
    }

    public function test_etl_command_refuses_while_locked(): void
    {
        $kunci = Cache::lock('etl-dw', 300);
        $this->assertTrue($kunci->get());

        $this->artisan('app:etl-dw')->assertFailed();

        $this->assertSame(0, DB::connection('dw')->table('etl_log')->count());
        $kunci->release();
    }

    public function test_map_page_shows_national_summary_from_the_warehouse(): void
    {
        $this->withoutVite();
        $this->seedProvinsi();
        $panti = $this->buatPanti('Jawa Timur', 'Kota Surabaya', ['jumlah_mustahik_layak' => 10]);
        $this->bayar($panti, 'mal', '2500000000.00', '2026-03-10 05:00:00', 'selesai');
        $this->artisan('app:etl-dw')->assertSuccessful();

        $this->actingAs(User::factory()->create(['role' => 'panitia', 'is_active' => true]))
            ->get(route('analitik.index'))
            ->assertOk()
            ->assertSee('Total zakat maal tersalurkan')
            ->assertSee('Rp2,50 miliar')
            ->assertSee('1</b> kabupaten/kota sudah menerima zakat', false);
    }

    public function test_dashboard_tabs_support_drill_down_slice_dice_and_pivot(): void
    {
        $this->withoutVite();
        $this->seedProvinsi();
        $panti = $this->buatPanti('Jawa Timur', 'Kota Surabaya', ['jumlah_mustahik_layak' => 10]);
        $this->bayar($panti, 'mal', '3000000.00', '2025-03-10 05:00:00', 'selesai', ['metode_pembayaran' => 'QRIS']);
        $this->bayar($panti, 'mal', '5000000.00', '2026-07-10 05:00:00', 'menunggu_alokasi', ['metode_pembayaran' => 'EW_GOPAY']);
        $this->bayar($panti, 'mal', '1000000.00', '2026-07-11 05:00:00', 'menunggu_alokasi', ['metode_pembayaran' => 'EW_OVO', 'status_pembayaran' => 'expired', 'paid_at' => null]);
        $this->artisan('app:etl-dw')->assertSuccessful();
        $panitia = User::factory()->create(['role' => 'panitia', 'is_active' => true]);
        $buka = fn (array $q) => $this->actingAs($panitia)->get(route('analitik.index', $q))->assertOk();

        // Slice waktu lewat preset dan rentang Dari–Sampai.
        $buka(['tab' => 'penyaluran', 'jenis' => 'mal'])->assertSee('Rp3,0 juta')->assertSee('Rp5,0 juta')->assertSee('Jul 2026');
        $buka(['tab' => 'penyaluran', 'periode' => 'tahun-2025'])->assertSee('Rp3,0 juta')->assertDontSee('Rp5,0 juta');
        $buka(['tab' => 'penyaluran', 'dari' => '2026-01', 'sampai' => '2026-12'])->assertSee('Rp5,0 juta')->assertDontSee('Rp3,0 juta');

        // Roll-up ke per tahun; kolom 2026 menjadi tautan drill-down ke bulan-bulannya.
        $buka(['tab' => 'penyaluran', 'per' => 'tahun'])->assertSee('per=bulan&amp;dari=2026-01&amp;sampai=2026-12', false);

        // Grafik Penyaluran memisahkan yang masuk dan yang sudah tersalurkan.
        $buka(['tab' => 'penyaluran', 'jenis' => 'mal'])->assertSee('Zakat tersalurkan per')->assertSee('Jul 2026: Rp5,0 juta masuk, Rp0 tersalurkan');

        // Slice wilayah: provinsi tanpa transaksi.
        $buka(['tab' => 'penyaluran', 'provinsi' => 'Bali'])->assertSee('Tidak ada data untuk filter ini');

        // Pivot ditukar: waktu sebagai baris (pivot ada di tab Pemerataan).
        $buka(['tab' => 'pemerataan', 'pivot' => 'waktu-wilayah', 'wil' => 'provinsi'])->assertSee('<th>Kuartal</th>', false)->assertSee('K3 2026');

        // Tabel wilayah × waktu dan peringkat panti hanya menghitung yang sudah tersalur (2025), bukan yang masih menunggu (2026).
        $s = \App\Support\OlapDw::penyaluran(\App\Support\OlapDw::filter(['jenis' => 'mal']), 'wilayah-waktu', 'provinsi');
        $this->assertEquals([3000000.0], array_column($s['teratas']['maal'], 'nilai'));
        $this->assertEquals(3000000, array_sum(array_map(fn ($baris) => array_sum(array_column($baris, 'rp')), $s['pivot']['sel'])));

        // DW 3: dice jenis + kanal.
        $buka(['tab' => 'pembayaran'])->assertSee('67%');
        $buka(['tab' => 'pembayaran', 'jenis' => 'mal', 'kanal' => 'ewallet'])->assertSee('GoPay')->assertDontSee('<b>QRIS</b>', false);

        // DW 2, muzakki, dan ringkasan. Tab Penyaluran tidak lagi memuat sudut wilayah.
        $buka(['tab' => 'pemerataan'])->assertSee('id="peta-zakat"', false)->assertSee('Panti yang paling banyak menerima');
        $buka(['tab' => 'penyaluran'])->assertDontSee('Wilayah × waktu')->assertSee('Tahapan penyaluran');
        $buka(['tab' => 'muzakki'])->assertSee('Asal muzakki')->assertDontSee('id="peta-zakat"', false);
        $buka([])->assertSee('Keberhasilan pembayaran')->assertSee('Cakupan wilayah');
        $this->actingAs($panitia)->get(route('analitik.index', ['periode' => 'kemarin']))->assertSessionHasErrors('periode');
    }

    public function test_equity_tab_reads_equity_fact_and_muzakki_origin(): void
    {
        $this->withoutVite();
        $this->seedProvinsi();
        $surabaya = $this->buatPanti('Jawa Timur', 'Kota Surabaya', ['jumlah_mustahik_layak' => 10]);
        $gresik = $this->buatPanti('Jawa Timur', 'Kab. Gresik', ['jumlah_mustahik_layak' => 10]);
        $this->buatPanti('Jawa Timur', 'Kab. Sidoarjo', ['jumlah_mustahik_layak' => 10]);
        $jatim = User::factory()->create(['role' => 'pemberi', 'provinsi' => 'Jawa Timur', 'kota_kabupaten' => 'Kota Surabaya'])->id;
        $bali = User::factory()->create(['role' => 'pemberi', 'provinsi' => 'Bali', 'kota_kabupaten' => 'Kota Denpasar'])->id;
        $this->bayar($surabaya, 'mal', '900000.00', '2026-03-10 05:00:00', 'selesai', ['user_id' => $jatim]);
        $this->bayar($gresik, 'mal', '100000.00', '2026-04-10 05:00:00', 'selesai', ['user_id' => $jatim]);
        $this->bayar($surabaya, 'mal', '500000.00', '2026-05-10 05:00:00', 'selesai', ['user_id' => $bali]);
        $this->artisan('app:etl-dw')->assertSuccessful();

        // Rata-rata Jawa Timur Rp50.000 per mustahik: Surabaya 140.000 → 100, Gresik 10.000 → 20, Sidoarjo 0.
        $m = OlapDw::pemerataan(OlapDw::filter(['jenis' => 'mal']));
        $this->assertNull($m['fitrah']);
        $this->assertSame(['berpanti' => 3, 'merata' => 1], array_intersect_key($m['maal'], ['berpanti' => 1, 'merata' => 1]));
        $this->assertSame(['Kab. Sidoarjo', 'Kab. Gresik', 'Kota Surabaya'], array_column($m['maal']['tertinggal'], 'kab_kota'));
        $this->assertSame([0, 20, 100], array_column($m['maal']['tertinggal'], 'indeks'));
        $this->assertSame(1, $m['maal']['kategori']['sangat_kurang']);

        // Kartu bisa dipencet: daftar kab/kota di baliknya cocok dengan angkanya.
        $daftar = function (string $rinci) {
            $halaman = $this->actingAs(User::factory()->create(['role' => 'panitia', 'is_active' => true]))
                ->get(route('analitik.index', ['tab' => 'pemerataan', 'rinci' => $rinci]))
                ->assertOk()->assertSee('id="rinci"', false)->viewData('data')['rinci'];

            return array_column($halaman->items(), 'kab_kota');
        };
        $this->assertSame(['Kota Surabaya'], $daftar('merata_maal'));
        $this->assertSame(['Kab. Sidoarjo'], $daftar('belum_maal'));

        // Rentang waktu ikut memotong: Maret saja → hanya Surabaya yang menerima.
        $maret = OlapDw::pemerataan(OlapDw::filter(['dari' => '2026-03', 'sampai' => '2026-03']));
        $this->assertSame(2, $maret['maal']['kategori']['belum_tersentuh']);

        $this->actingAs(User::factory()->create(['role' => 'panitia', 'is_active' => true]))
            ->get(route('analitik.index', ['tab' => 'pemerataan']))
            ->assertOk()
            ->assertSee('Kab/kota yang paling sedikit kebagian')
            ->assertSee('1 <span>/ 3</span>', false)        // kab/kota merata (maal)
            ->assertSee(route('analitik.kabkota', ['jawa-timur', 'kab-sidoarjo']), false) // baris tertinggal bisa diklik
            ->assertSee('id="peta-zakat"', false);

        $this->actingAs(User::factory()->create(['role' => 'panitia', 'is_active' => true]))
            ->get(route('analitik.index', ['tab' => 'muzakki']))
            ->assertOk()
            ->assertSeeInOrder(['Berzakat lebih dari sekali', '50%'])  // 1 dari 2 muzakki
            ->assertSeeInOrder(['Asal muzakki', 'Jawa Timur', '100%', 'Bali', '0%']);

        // Kartu Pembayaran bisa dipencet: riwayatnya cocok dengan angka di kartu.
        $b = OlapDw::pembayaran(OlapDw::filter([]));
        foreach (['bayar_semua' => $b['pesanan'], 'bayar_berhasil' => $b['berhasil'], 'bayar_terbesar' => $b['berhasil'], 'bayar_waktu' => $b['berhasil']] as $rinci => $jumlah) {
            $halaman = $this->actingAs(User::factory()->create(['role' => 'panitia', 'is_active' => true]))
                ->get(route('analitik.index', ['tab' => 'pembayaran', 'rinci' => $rinci]))
                ->assertOk()->assertSee('id="rinci"', false)->assertSee('rinci=bayar_berhasil', false)->viewData('data')['rinci'];
            $this->assertSame($jumlah, $halaman->total(), $rinci);
        }

        // Batang jam: daftar orang pada jam itu sama banyak dengan tinggi batangnya.
        $jam = array_search(max($b['jam']), $b['jam'], true);
        $halaman = $this->actingAs(User::factory()->create(['role' => 'panitia', 'is_active' => true]))
            ->get(route('analitik.index', ['tab' => 'pembayaran', 'rinci' => 'bayar_berhasil', 'jam' => $jam]))
            ->assertOk()->viewData('data')['rinci'];
        $this->assertSame($b['jam'][$jam], $halaman->total());

        // Kartu Muzakki bisa dipencet: isi daftarnya cocok dengan angka di kartu.
        $a = OlapDw::aliran(OlapDw::filter([]));
        foreach (['muzakki' => 2, 'berulang' => 1, 'transaksi' => $a['transaksi'], 'lintas' => $a['lintas']] as $rinci => $jumlah) {
            $halaman = $this->actingAs(User::factory()->create(['role' => 'panitia', 'is_active' => true]))
                ->get(route('analitik.index', ['tab' => 'muzakki', 'rinci' => $rinci]))
                ->assertOk()->assertSee('id="rinci"', false)->viewData('data')['rinci'];
            $this->assertSame($jumlah, $halaman->total(), $rinci);
        }
    }

    public function test_province_page_shows_regencies_with_rice_and_money_separately(): void
    {
        $this->withoutVite();
        $this->seedProvinsi();
        $surabaya = $this->buatPanti('Jawa Timur', 'Kota Surabaya', ['jumlah_mustahik_layak' => 10]);
        $this->buatPanti('Jawa Timur', 'Kab. Gresik', ['jumlah_mustahik_layak' => 10]);
        $this->bayar($surabaya, 'mal', '3000000.00', '2026-03-10 05:00:00', 'selesai');
        $fitrah = $this->bayar($surabaya, 'fitrah', '60000.00', '2026-03-12 05:00:00', 'selesai', ['biaya_admin_snapshot' => '1000.00', 'ongkir_snapshot' => '9000.00']);
        DB::table('transaksi_fitrah')->insert(['transaksi_id' => $fitrah, 'katalog_beras_id' => $this->buatKatalog(), 'nama_beras_snapshot' => 'Medium', 'harga_per_kg_snapshot' => 13000, 'jumlah_jiwa' => 3, 'total_beras_kg' => '7.50', 'total_biaya_fitrah' => 50000]);
        $this->artisan('app:etl-dw')->assertSuccessful();
        $panitia = User::factory()->create(['role' => 'panitia', 'is_active' => true]);

        $this->actingAs($panitia)->get(route('analitik.provinsi', 'jawa-timur'))
            ->assertOk()
            ->assertSee('Kota Surabaya menerima beras fitrah terbanyak')
            ->assertSee('7,5 kg')
            ->assertSee('Rp3,0 juta')
            ->assertSee('belum menerima beras')
            ->assertSee('data-provinsi="Jawa Timur"', false);
        $this->actingAs($panitia)->get(route('analitik.provinsi', 'tidak-ada'))->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'pemberi']))->get(route('analitik.provinsi', 'jawa-timur'))->assertForbidden();
    }

    public function test_regency_page_lists_each_orphanage_with_rice_and_money(): void
    {
        $this->withoutVite();
        $this->seedProvinsi();
        $harapan = $this->buatPanti('Jawa Timur', 'Kota Surabaya', ['nama' => 'Panti Harapan', 'jumlah_mustahik_layak' => 10]);
        $this->buatPanti('Jawa Timur', 'Kota Surabaya', ['nama' => 'Panti Sepi', 'jumlah_mustahik_layak' => 5]);
        $this->bayar($harapan, 'mal', '4000000.00', '2026-03-10 05:00:00', 'selesai');
        $this->artisan('app:etl-dw')->assertSuccessful();
        $panitia = User::factory()->create(['role' => 'panitia', 'is_active' => true]);

        $this->actingAs($panitia)->get(route('analitik.kabkota', ['jawa-timur', 'kota-surabaya']))
            ->assertOk()
            ->assertSeeInOrder(['Panti Harapan', 'Rp4,0 juta', '10 Maret 2026', 'Panti Sepi', 'belum pernah'])
            ->assertSee('1</b> dari 2 panti sudah menerima zakat', false);
        $this->actingAs($panitia)->get(route('analitik.kabkota', ['jawa-timur', 'kota-tidak-ada']))->assertNotFound();
        $this->actingAs($panitia)->get(route('analitik.provinsi', 'jawa-timur'))
            ->assertSee('kabupaten/kota sudah menerima zakat')
            ->assertSee('kabupaten/kota belum menerima');
    }

    public function test_summary_cards_and_day_bars_open_named_details(): void
    {
        $this->withoutVite();
        $this->seedProvinsi();
        $panti = $this->buatPanti('Jawa Timur', 'Kota Surabaya', ['nama' => 'Panti Harapan', 'jumlah_mustahik_layak' => 10]);
        $muzakki = fn (string $nama) => User::factory()->create(['role' => 'pemberi', 'nama' => $nama, 'provinsi' => 'Jawa Timur', 'kota_kabupaten' => 'Kota Surabaya'])->id;
        $this->bayar($panti, 'mal', '3000000.00', '2026-03-10 05:00:00', 'selesai', ['user_id' => $muzakki('Budi Rincian')]);
        $this->bayar($panti, 'mal', '2000000.00', '2026-03-11 05:00:00', 'menunggu_alokasi', ['user_id' => $muzakki('Siti Rincian')]);
        $this->bayar($panti, 'mal', '1000000.00', '2026-03-11 06:00:00', 'menunggu_alokasi', ['user_id' => $muzakki('Tono Batal'), 'status_pembayaran' => 'cancelled', 'paid_at' => null]);
        $this->artisan('app:etl-dw')->assertSuccessful();
        $panitia = User::factory()->create(['role' => 'panitia', 'is_active' => true]);
        $buka = fn (array $q) => $this->actingAs($panitia)->get(route('analitik.index', $q))->assertOk();

        // Tanpa dipencet, tidak ada nama; kartu dan batang harian menjadi tautan rincian.
        $buka(['per' => 'hari', 'dari' => '2026-03', 'sampai' => '2026-03'])
            ->assertDontSee('Budi Rincian')
            ->assertSee('rinci=fitrah', false)
            ->assertSee('rinci=maal&amp;tgl=2026-03-10#rinci', false);

        $buka(['rinci' => 'maal'])->assertSee('Budi Rincian')->assertSee('Siti Rincian')->assertSee('Panti Harapan')->assertDontSee('Tono Batal');
        $buka(['rinci' => 'maal', 'tgl' => '2026-03-10'])->assertSee('Budi Rincian')->assertDontSee('Siti Rincian');
        $buka(['rinci' => 'pesanan'])->assertSee('Tono Batal')->assertSee('Budi Rincian');
        $buka(['rinci' => 'daerah'])->assertSee('Daerah penerima zakat')->assertSee('Kota Surabaya')->assertSee('Rp5,0 juta');

        $this->actingAs(User::factory()->create(['role' => 'pemberi']))
            ->get(route('analitik.index', ['rinci' => 'maal']))->assertForbidden();
    }

    public function test_distribution_tab_opens_delivery_history(): void
    {
        $this->withoutVite();
        $this->seedProvinsi();
        $panti = $this->buatPanti('Jawa Timur', 'Kota Surabaya', ['nama' => 'Panti Harapan', 'jumlah_mustahik_layak' => 10]);
        $fitrah = $this->bayar($panti, 'fitrah', '60000.00', '2026-03-10 05:00:00', 'selesai');
        DB::table('transaksi_fitrah')->insert(['transaksi_id' => $fitrah, 'katalog_beras_id' => $this->buatKatalog(), 'nama_beras_snapshot' => 'Medium', 'harga_per_kg_snapshot' => 13000, 'jumlah_jiwa' => 2, 'total_beras_kg' => '5.00', 'total_biaya_fitrah' => 50000]);
        $this->bayar($panti, 'mal', '2000000.00', '2026-03-11 05:00:00', 'menunggu_alokasi');
        $panitia = User::factory()->create(['role' => 'panitia', 'is_active' => true]);
        $trip = DB::table('perjalanan_pengiriman')->insertGetId(['kode_perjalanan' => 'TRIP-UJI', 'gudang_id' => $this->gudangId('Jawa Timur'), 'panitia_id' => $panitia->id,
            'kendaraan' => 'Mobil bak uji', 'kapasitas_kg' => 1000, 'jadwal_berangkat' => '2026-03-12 00:30:00', 'berangkat_at' => '2026-03-12 00:30:00', 'status' => 'selesai']);
        $titik = DB::table('titik_pengiriman')->insertGetId(['perjalanan_pengiriman_id' => $trip, 'yayasan_id' => $panti, 'urutan' => 1, 'jumlah_kg' => '5.00', 'status' => 'diterima', 'diterima_at' => '2026-03-12 03:00:00']);
        DB::table('alokasi_transaksi')->insert(['transaksi_id' => $fitrah, 'yayasan_id' => $panti, 'titik_pengiriman_id' => $titik, 'jumlah_kg' => '5.00', 'status' => 'selesai']);
        $this->artisan('app:etl-dw')->assertSuccessful();
        $buka = fn (array $q) => $this->actingAs($panitia)->get(route('analitik.index', ['tab' => 'penyaluran', ...$q]))->assertOk();

        $buka(['per' => 'hari', 'dari' => '2026-03', 'sampai' => '2026-03'])
            ->assertDontSee('Mobil bak uji')
            ->assertSee('rinci=kirim_fitrah&amp;tgl=2026-03-10#rinci', false);
        // Jam disimpan UTC, ditampilkan WIB.
        $buka(['rinci' => 'kirim_fitrah'])->assertSeeInOrder(['12 Mar 2026, 07.30', 'Mobil bak uji', '5 kg', 'Panti Harapan', 'diterima 12 Mar 2026, 10.00']);
        $buka(['rinci' => 'kirim_fitrah', 'tgl' => '2026-03-11'])->assertDontSee('Mobil bak uji');
        $buka(['rinci' => 'kirim_maal'])->assertSee('Rp2.000.000')->assertSee('11 Mar 2026');
        $buka(['rinci' => 'belum'])->assertSee('Zakat yang belum tersalurkan')->assertSee('Rp2.000.000');
        $buka(['rinci' => 'waktu'])->assertSee('Waktu penyaluran per transaksi');
    }

    private function bayar(int $panti, string $jenis, string $total, ?string $dibayarUtc, string $salur = 'menunggu_alokasi', array $ubah = []): int
    {
        return DB::table('transaksi_zakat')->insertGetId([
            'kode_transaksi' => 'T-'.Str::ulid(),
            'user_id' => User::factory()->create(['role' => 'pemberi', 'provinsi' => 'Jawa Timur', 'kota_kabupaten' => 'Kota Surabaya'])->id,
            'yayasan_id' => $panti,
            'jenis_zakat' => $jenis,
            'total_nominal' => $total,
            'status_pembayaran' => 'simulated_paid',
            'status_penyaluran' => $salur,
            'paid_at' => $dibayarUtc,
            'created_at' => $dibayarUtc,
            ...$ubah,
        ]);
    }
}
