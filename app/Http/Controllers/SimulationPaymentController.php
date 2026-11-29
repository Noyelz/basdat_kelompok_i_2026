<?php

namespace App\Http\Controllers;

use App\Models\TransaksiZakat;
use App\Support\PembayaranSimulasi;
use Carbon\CarbonImmutable;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SimulationPaymentController extends Controller
{
    public function show(Request $request, int $id): View
    {
        TransaksiZakat::expirePending();
        $pesanan = $this->pesananMilikUser($request, $id);
        $qrDataUri = null;
        $scanUrl = null;

        $metode = $pesanan->metode_pembayaran_id
            ? DB::table('metode_pembayaran')->where('id', $pesanan->metode_pembayaran_id)->first()
            : null;
        $daftarMetode = DB::table('metode_pembayaran')->where('is_active', true)->orderBy('urutan')->get()->groupBy('kanal');
        $nomorVa = $metode ? PembayaranSimulasi::nomorVa($metode->kode, $id) : null;

        // QR hanya untuk QRIS dan e-wallet; Virtual Account memakai nomor VA.
        if ($pesanan->status_pembayaran === 'pending' && $metode && $metode->kanal !== 'va_bank') {
            $token = Crypt::decryptString($pesanan->qr_payload);
            $scanUrl = route('muzakki.payment.scan', $token);
            $qrDataUri = (new SvgWriter)->write(new QrCode($scanUrl))->getDataUri();
        }

        $bukti = DB::table('bukti_serah_terima')
            ->join('alokasi_transaksi', 'alokasi_transaksi.id', '=', 'bukti_serah_terima.alokasi_transaksi_id')
            ->where('alokasi_transaksi.transaksi_id', $id)
            ->orderBy('bukti_serah_terima.id')
            ->get(['bukti_serah_terima.id', 'bukti_serah_terima.pihak']);

        $pemilikMaal = $pesanan->jenis_zakat === 'mal'
            ? DB::table('subjek_zakat_maal')
                ->where('transaksi_id', $id)
                ->where('user_id', $request->user()->id)
                ->where('is_snapshot', true)
                ->orderBy('id')
                ->get(['hubungan', 'nama_tampilan', 'tabungan', 'emas_gram', 'investasi', 'aset_dagang', 'piutang', 'utang', 'tanggal_haul', 'sudah_haul', 'harta_bersih', 'nisab_snapshot', 'zakat_wajib'])
            : collect();

        return view('muzakki.payment', compact('pesanan', 'qrDataUri', 'scanUrl', 'bukti', 'pemilikMaal', 'metode', 'daftarMetode', 'nomorVa'));
    }

    public function scan(string $token): Response
    {
        $pesanan = DB::table('percobaan_pembayaran')
            ->join('transaksi_zakat', 'transaksi_zakat.id', '=', 'percobaan_pembayaran.transaksi_id')
            ->join('yayasan', 'yayasan.id', '=', 'transaksi_zakat.yayasan_id')
            ->where('percobaan_pembayaran.token_hash', hash('sha256', $token))
            ->leftJoin('metode_pembayaran', 'metode_pembayaran.id', '=', 'transaksi_zakat.metode_pembayaran_id')
            ->where('transaksi_zakat.mode_pembayaran', 'simulation')
            ->first([
                'metode_pembayaran.nama as nama_metode',
                'metode_pembayaran.kanal',
                'transaksi_zakat.kode_transaksi',
                'transaksi_zakat.total_nominal',
                'transaksi_zakat.status_pembayaran',
                'transaksi_zakat.expired_at',
                'yayasan.nama as nama_panti',
                'percobaan_pembayaran.status as status_percobaan',
                'percobaan_pembayaran.expired_at as qr_expired_at',
            ]);
        abort_unless($pesanan, 404);

        $bisaDibayar = $pesanan->status_pembayaran === 'pending'
            && $pesanan->status_percobaan === 'pending'
            && CarbonImmutable::parse($pesanan->expired_at)->isFuture()
            && CarbonImmutable::parse($pesanan->qr_expired_at)->isFuture();
        $sudahDibayar = $pesanan->status_pembayaran === 'simulated_paid'
            && $pesanan->status_percobaan === 'simulated_paid';

        return response()->view('muzakki.payment-scan', compact('pesanan', 'token', 'bisaDibayar', 'sudahDibayar'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function pay(Request $request, string $token): RedirectResponse
    {
        $percobaan = DB::table('percobaan_pembayaran')->where('token_hash', hash('sha256', $token))->first();
        abort_unless($percobaan, 404);

        $baruDibayar = PembayaranSimulasi::catat((int) $percobaan->transaksi_id, (int) $percobaan->id, null, $request->ip(), lewatQr: true);

        return redirect()->route('muzakki.payment.scan', $token)
            ->with('success', $baruDibayar
                ? 'Konfirmasi pembayaran berhasil dicatat. Penyaluran tetap menunggu proses panitia.'
                : 'Konfirmasi pembayaran untuk QR ini sudah tercatat.');
    }

    public function confirm(Request $request, int $id): RedirectResponse
    {
        $pesanan = DB::table('transaksi_zakat')->where('id', $id)->where('user_id', $request->user()->id)->first();
        abort_unless($pesanan, 404);
        // Pesanan yang tidak lagi menunggu pembayaran ditangani catat() agar pesannya sesuai keadaan.
        if ($pesanan->status_pembayaran === 'pending' && ! $pesanan->metode_pembayaran_id) {
            throw ValidationException::withMessages(['metode' => 'Pilih metode pembayaran terlebih dahulu.']);
        }
        $percobaan = DB::table('percobaan_pembayaran')->where('transaksi_id', $id)->orderByDesc('id')->first();
        abort_unless($percobaan, 404);

        $baruDibayar = PembayaranSimulasi::catat($id, (int) $percobaan->id, $request->user()->id, $request->ip());

        return redirect()->route('muzakki.payment.show', $id)
            ->with('success', $baruDibayar
                ? 'Pembayaran (simulasi) berhasil dicatat. Penyaluran menunggu proses panitia.'
                : 'Pembayaran pesanan ini sudah tercatat.');
    }

    public function chooseMethod(Request $request, int $id): RedirectResponse
    {
        $kode = (string) $request->input('metode');
        $request->session()->setPreviousUrl(route('muzakki.payment.show', $id));

        DB::transaction(function () use ($request, $id, $kode): void {
            $pesanan = DB::table('transaksi_zakat')->where('id', $id)->lockForUpdate()->first();
            abort_unless($pesanan && $pesanan->user_id === $request->user()->id, 404);
            if ($pesanan->status_pembayaran !== 'pending' || ! CarbonImmutable::parse($pesanan->expired_at)->isFuture()) {
                throw ValidationException::withMessages(['metode' => 'Metode hanya dapat dipilih selagi pesanan menunggu pembayaran.']);
            }

            $metode = DB::table('metode_pembayaran')->where('kode', $kode)->where('is_active', true)->first();
            if (! $metode) {
                throw ValidationException::withMessages(['metode' => 'Metode pembayaran tidak tersedia.']);
            }

            DB::table('transaksi_zakat')->where('id', $id)->update([
                'metode_pembayaran_id' => $metode->id,
                'metode_pembayaran' => $metode->kode,
                'payment_gateway_ref' => PembayaranSimulasi::nomorVa($metode->kode, $id),
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('muzakki.payment.show', $id);
    }

    public function cancel(Request $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id): void {
            $pesanan = DB::table('transaksi_zakat')->where('id', $id)->lockForUpdate()->first();
            abort_unless($pesanan && $pesanan->user_id === $request->user()->id, 404);
            abort_unless($pesanan->status_pembayaran === 'pending', 422, 'Hanya pesanan yang masih menunggu pembayaran dapat dibatalkan.');

            DB::table('transaksi_zakat')->where('id', $id)->update(['status_pembayaran' => 'cancelled', 'updated_at' => now()]);
            DB::table('percobaan_pembayaran')->where('transaksi_id', $id)->where('status', 'pending')->update(['status' => 'cancelled', 'updated_at' => now()]);
            DB::table('reservasi_stok')->where('transaksi_id', $id)->where('status', 'active')->update(['status' => 'cancelled', 'released_at' => now(), 'updated_at' => now()]);

            DB::table('audit_log')->insert([
                'actor_user_id' => $request->user()->id,
                'aksi' => 'pesanan.dibatalkan',
                'jenis_objek' => 'transaksi_zakat',
                'objek_id' => $id,
                'detail' => json_encode(['jenis_zakat' => $pesanan->jenis_zakat], JSON_THROW_ON_ERROR),
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        });

        return redirect()->route('muzakki.payment.show', $id)->with('success', 'Pesanan dibatalkan dan reservasi stok dilepas.');
    }

    private function pesananMilikUser(Request $request, int $id): object
    {
        $pesanan = DB::table('transaksi_zakat')
            ->join('yayasan', 'yayasan.id', '=', 'transaksi_zakat.yayasan_id')
            ->leftJoin('transaksi_fitrah', 'transaksi_fitrah.transaksi_id', '=', 'transaksi_zakat.id')
            ->leftJoin('transaksi_mal', 'transaksi_mal.transaksi_id', '=', 'transaksi_zakat.id')
            ->where('transaksi_zakat.id', $id)
            ->where('transaksi_zakat.user_id', $request->user()->id)
            ->select('transaksi_zakat.*', 'yayasan.nama as nama_panti', 'transaksi_fitrah.nama_beras_snapshot', 'transaksi_fitrah.jumlah_jiwa', 'transaksi_fitrah.total_beras_kg', 'transaksi_fitrah.harga_per_kg_snapshot', 'transaksi_mal.nilai_nisab', 'transaksi_mal.total_zakat_wajib', 'transaksi_mal.harga_emas_per_gram_snapshot', 'transaksi_mal.sumber_harga_emas_snapshot')
            ->first();
        abort_unless($pesanan, 404);

        return $pesanan;
    }
}
