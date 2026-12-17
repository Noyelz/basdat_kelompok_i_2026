<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminEnvSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminEnvSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_env_seeder_creates_and_updates_hashed_admin_when_configured(): void
    {
        config([
            'admin.name' => 'Admin Uji',
            'admin.email' => 'admin.uji@example.test',
            'admin.password' => 'SandiAdmin1234',
        ]);

        $this->seed(AdminEnvSeeder::class);

        $admin = User::query()->where('email', 'admin.uji@example.test')->first();
        $this->assertNotNull($admin);
        $this->assertSame('Admin Uji', $admin->nama);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertNotSame('SandiAdmin1234', $admin->pass_hash);
        $this->assertTrue(Hash::check('SandiAdmin1234', $admin->pass_hash));

        config(['admin.password' => 'SandiAdminBaru56']);
        $this->seed(AdminEnvSeeder::class);

        $this->assertSame(1, User::query()->where('email', 'admin.uji@example.test')->count());
        $this->assertTrue(Hash::check('SandiAdminBaru56', $admin->fresh()->pass_hash));
    }

    public function test_admin_env_seeder_skips_when_credentials_are_blank(): void
    {
        config([
            'admin.name' => 'Admin Kosong',
            'admin.email' => '',
            'admin.password' => '',
        ]);

        $this->seed(AdminEnvSeeder::class);

        $this->assertSame(0, User::query()->where('role', 'admin')->count());
    }
}
