<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Buat atau perbarui akun admin awal dari .env (config/admin.php).
 * Kata sandi selalu disimpan sebagai hash bcrypt. Aman dijalankan berulang.
 */
class AdminEnvSeeder extends Seeder
{
    public function run(): void
    {
        $email = trim((string) config('admin.email', ''));
        $password = (string) config('admin.password', '');
        $name = trim((string) config('admin.name', 'Admin Portal Zakat')) ?: 'Admin Portal Zakat';

        if ($email === '' || $password === '') {
            return;
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'nama' => $name,
                'pass_hash' => Hash::make($password),
                'role' => 'admin',
                'is_active' => true,
                'must_change_password' => false,
            ],
        );
    }
}
