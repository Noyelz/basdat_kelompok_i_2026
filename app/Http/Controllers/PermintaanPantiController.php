<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PermintaanPantiController extends Controller
{
    /** PJ mengajukan kebutuhan; pengajuan yang masih menunggu diganti. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'beras_kg' => ['nullable', 'required_without:nominal', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'nominal' => ['nullable', 'decimal:0,2', 'gt:0', 'max:9999999999999.99'],
            'keterangan' => ['required', 'string', 'max:1000'],
        ], ['beras_kg.required_without' => 'Isi jumlah beras, jumlah uang, atau keduanya.']);

        DB::transaction(function () use ($request, $data): void {
            $panti = DB::table('yayasan')->where('pj_user_id', $request->user()->id)->lockForUpdate()->first();
            abort_unless($panti && $panti->status_verif === 'verified' && $panti->is_active, 422, 'Panti harus terverifikasi dan aktif sebelum mengajukan kebutuhan.');

            DB::table('permintaan_panti')->where('yayasan_id', $panti->id)->where('status', 'menunggu')
                ->update(['status' => 'ditutup', 'updated_at' => now()]);
            DB::table('permintaan_panti')->insert([
                'yayasan_id' => $panti->id,
                'diajukan_oleh' => $request->user()->id,
                'beras_kg' => $data['beras_kg'] ?? null,
                'nominal' => $data['nominal'] ?? null,
                'keterangan' => $data['keterangan'],
                'status' => 'menunggu',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Permintaan terkirim dan menunggu pemeriksaan panitia.');
    }

    /** PJ menutup permintaannya sendiri. */
    public function close(Request $request, int $id): RedirectResponse
    {
        $diubah = DB::table('permintaan_panti')
            ->where('id', $id)
            ->whereIn('yayasan_id', DB::table('yayasan')->where('pj_user_id', $request->user()->id)->select('id'))
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->update(['status' => 'ditutup', 'updated_at' => now()]);
        abort_unless($diubah, 404);

        return back()->with('success', 'Permintaan ditutup.');
    }

    /** Panitia menyetujui atau menolak. */
    public function review(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['disetujui', 'ditolak'])],
            'catatan' => ['nullable', 'required_if:status,ditolak', 'string', 'max:1000'],
        ], ['catatan.required_if' => 'Tulis alasan penolakan.']);

        DB::transaction(function () use ($request, $data, $id): void {
            $permintaan = DB::table('permintaan_panti')->where('id', $id)->lockForUpdate()->first();
            abort_unless($permintaan, 404);
            abort_unless($permintaan->status === 'menunggu', 422, 'Permintaan ini sudah diproses.');

            if ($data['status'] === 'disetujui') {
                // Satu panti hanya punya satu permintaan yang tampil.
                DB::table('permintaan_panti')->where('yayasan_id', $permintaan->yayasan_id)->where('status', 'disetujui')
                    ->update(['status' => 'ditutup', 'updated_at' => now()]);
            }
            DB::table('permintaan_panti')->where('id', $id)->update([
                'status' => $data['status'],
                'catatan' => $data['catatan'] ?? null,
                'diperiksa_oleh' => $request->user()->id,
                'diperiksa_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('audit_log')->insert([
                'actor_user_id' => $request->user()->id,
                'aksi' => 'permintaan_panti.'.$data['status'],
                'jenis_objek' => 'permintaan_panti',
                'objek_id' => $id,
                'detail' => json_encode(['yayasan_id' => $permintaan->yayasan_id], JSON_THROW_ON_ERROR),
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        });

        return back()->with('success', $data['status'] === 'disetujui' ? 'Permintaan disetujui dan tampil bagi muzakki.' : 'Permintaan ditolak.');
    }
}
