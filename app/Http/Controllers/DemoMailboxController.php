<?php

namespace App\Http\Controllers;

use App\Support\ResetSandi;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Pengganti kotak masuk email. Khusus demo lokal.
 */
class DemoMailboxController extends Controller
{
    public function index(): Response
    {
        abort_unless(ResetSandi::aktif(), 404);
        $surat = DB::table('kotak_surat_demo')->orderByDesc('id')->limit(50)->get();

        return response()->view('kotak-surat-demo', compact('surat'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
