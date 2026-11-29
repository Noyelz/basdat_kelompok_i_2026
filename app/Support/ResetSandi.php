<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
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
        return config('demo.mailbox') && ! app()->isProduction();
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
}
