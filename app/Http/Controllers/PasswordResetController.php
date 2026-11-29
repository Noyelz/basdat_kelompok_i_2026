<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ResetSandi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showRequest(): View
    {
        abort_unless(ResetSandi::aktif(), 404);

        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        abort_unless(ResetSandi::aktif(), 404);
        $data = $request->validate(['email' => ['required', 'email', 'max:191']]);

        $user = User::where('email', $data['email'])->first();
        if ($user && ResetSandi::bolehReset($user)) {
            DB::transaction(function () use ($user): void {
                $token = ResetSandi::buatToken($user);
                // Link dibentuk dari APP_URL, bukan dari host permintaan yang bisa dipalsukan.
                $tautan = rtrim((string) config('app.url'), '/').route('password.reset', $token, false);

                DB::table('kotak_surat_demo')->insert([
                    'penerima' => $user->email,
                    'subjek' => 'Reset kata sandi Portal Zakat',
                    'isi' => "Halo {$user->nama},\n\nBuka link di bawah untuk membuat kata sandi baru. Link berlaku ".ResetSandi::MENIT_BERLAKU." menit dan hanya bisa dipakai sekali. Abaikan surat ini jika Anda tidak memintanya.",
                    'tautan' => $tautan,
                    'created_at' => now(),
                ]);
            });
        }

        // Jawaban sama untuk semua email agar tidak membocorkan akun mana yang terdaftar.
        return back()->with('success', 'Jika email terdaftar, link reset telah dikirim.');
    }

    public function showReset(string $token): Response|RedirectResponse
    {
        abort_unless(ResetSandi::aktif(), 404);
        if (! ResetSandi::akunUntukToken($token)) {
            return $this->tokenTidakSah();
        }

        return response()->view('auth.reset-password', compact('token'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function reset(Request $request, string $token): RedirectResponse
    {
        abort_unless(ResetSandi::aktif(), 404);
        if (! ResetSandi::akunUntukToken($token)) {
            return $this->tokenTidakSah();
        }
        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);

        if (! ResetSandi::pakai($token, $data['password'], $request->ip())) {
            return $this->tokenTidakSah();
        }

        return redirect()->route('login')->with('success', 'Kata sandi berhasil diganti. Silakan masuk dengan kata sandi baru.');
    }

    private function tokenTidakSah(): RedirectResponse
    {
        return redirect()->route('password.request')
            ->withErrors(['token' => 'Link reset tidak berlaku atau sudah kedaluwarsa. Minta link baru.']);
    }
}
