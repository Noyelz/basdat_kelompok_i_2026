<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Aturan token reset kata sandi. Token hanya disimpan sebagai hash.
 */
class ResetSandi
{
    public const MENIT_BERLAKU = 60;

    private const ROLE_BOLEH = ['pemberi', 'pj', 'panitia'];

    public static function aktif(): bool
    {
        // Hanya di komputer pengembang/pengujian; server mana pun di luar itu selalu mati.
        return config('demo.mailbox') && app()->environment('local', 'testing');
    }

    public static function bolehReset(User $user): bool
    {
        return $user->is_active && in_array($user->role, self::ROLE_BOLEH, true);
    }

    /**
     * Buat token baru dan batalkan token lama milik akun itu.
     */
    public static function buatToken(User $user): string
    {
        $token = Str::random(64);
        DB::table('token_reset_sandi')->upsert([[
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'expired_at' => now()->addMinutes(self::MENIT_BERLAKU),
            'created_at' => now(),
        ]], ['user_id'], ['token_hash', 'expired_at', 'created_at']);

        return $token;
    }

    /**
     * Akun pemilik token yang masih sah, atau null. Tidak mengubah apa pun.
     */
    public static function akunUntukToken(string $token): ?User
    {
        $baris = DB::table('token_reset_sandi')
            ->where('token_hash', hash('sha256', $token))
            ->where('expired_at', '>', now())
            ->first();
        $user = $baris ? User::find($baris->user_id) : null;

        return $user && self::bolehReset($user) ? $user : null;
    }

    /**
     * Ganti kata sandi memakai token, sekali saja.
     *
     * @return bool false bila token tidak sah
     */
    public static function pakai(string $token, string $passwordBaru, ?string $ip): bool
    {
        return DB::transaction(function () use ($token, $passwordBaru, $ip): bool {
            $baris = DB::table('token_reset_sandi')->where('token_hash', hash('sha256', $token))->lockForUpdate()->first();
            if (! $baris || ! CarbonImmutable::parse($baris->expired_at)->isFuture()) {
                return false;
            }
            $user = User::query()->whereKey($baris->user_id)->lockForUpdate()->first();
            if (! $user || ! self::bolehReset($user)) {
                return false;
            }

            $user->forceFill(['pass_hash' => Hash::make($passwordBaru)])->save();
            DB::table('token_reset_sandi')->where('id', $baris->id)->delete();
            DB::table('audit_log')->insert([
                'actor_user_id' => $user->id,
                'aksi' => 'akun.sandi_direset',
                'jenis_objek' => 'user',
                'objek_id' => $user->id,
                'detail' => json_encode(['role' => $user->role], JSON_THROW_ON_ERROR),
                'ip_address' => $ip,
                'created_at' => now(),
            ]);

            return true;
        }, attempts: 3);
    }
}
