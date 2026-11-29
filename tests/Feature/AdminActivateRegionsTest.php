<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuatDataGudang;
use Tests\TestCase;

class AdminActivateRegionsTest extends TestCase
{
    use BuatDataGudang;
    use LazilyRefreshDatabase;

    public function test_activate_all_only_activates_regions_with_future_deadline(): void
    {
        $this->seedProvinsi();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $ids = DB::table('wilayah_layanan')->orderBy('id')->pluck('id');
        DB::table('wilayah_layanan')->whereIn('id', $ids->take(30))->update(['batas_checkout_at' => now()->addDays(20)]);
        DB::table('wilayah_layanan')->whereIn('id', $ids->skip(30))->update(['batas_checkout_at' => now()->subDay()]);

        $this->actingAs($admin)->post(route('admin.wilayah.activate-all'))
            ->assertRedirect()
            ->assertSessionHas('success', '30 wilayah diaktifkan. 8 wilayah dilewati karena batas checkout belum diisi atau sudah lewat.');

        $this->assertSame(30, DB::table('wilayah_layanan')->where('is_active', true)->count());
        $this->assertSame(0, DB::table('wilayah_layanan')->whereIn('id', $ids->skip(30))->where('is_active', true)->count());
        $this->assertDatabaseHas('audit_log', ['actor_user_id' => $admin->id, 'aksi' => 'wilayah.diaktifkan_semua']);
    }

    public function test_activate_all_without_deadlines_shows_explanation(): void
    {
        $this->seedProvinsi();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->from(route('admin.dashboard'))->post(route('admin.wilayah.activate-all'))
            ->assertRedirectToRoute('admin.dashboard')
            ->assertSessionHasErrors(['wilayah' => 'Belum ada wilayah yang bisa diaktifkan. Simpan tanggal Idulfitri di Pengaturan operasional terlebih dahulu.']);

        $this->assertSame(0, DB::table('wilayah_layanan')->where('is_active', true)->count());
    }

    public function test_activate_all_with_passed_deadlines_explains_the_real_reason(): void
    {
        $this->seedProvinsi();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        DB::table('wilayah_layanan')->update(['batas_checkout_at' => now()->subDay()]);

        $this->actingAs($admin)->from(route('admin.dashboard'))->post(route('admin.wilayah.activate-all'))
            ->assertSessionHasErrors(['wilayah' => 'Belum ada wilayah yang bisa diaktifkan: batas checkout semua wilayah sudah lewat atau tarif pengirimannya belum diisi.']);
    }

    public function test_non_admin_cannot_activate_all(): void
    {
        $this->seedProvinsi();
        $panitia = User::factory()->create(['role' => 'panitia', 'is_active' => true]);

        $this->actingAs($panitia)->post(route('admin.wilayah.activate-all'))->assertForbidden();
    }
}
