<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use Database\Seeders\Identity\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Kriteria selesai Modul 01: akses langsung ke URL tanpa izin -> 403,
 * tamu -> login, pengguna berizin -> dasbor dengan props auth.can.
 */
class DashboardAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dasbor')->assertRedirect('/login');
    }

    public function test_user_without_dashboard_view_gets_403_on_direct_url_access(): void
    {
        // Akun login tanpa role/permission apa pun.
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dasbor')
            ->assertForbidden();
    }

    public function test_user_with_dashboard_view_sees_dashboard_with_can_props(): void
    {
        $student = User::factory()->siswa()->create();

        $this->actingAs($student)
            ->get('/dasbor')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('identity/dashboard')
                ->where('auth.user.email', $student->email)
                ->where('auth.user.roles', ['siswa'])
                ->where('auth.can.dashboard.view', true)
                // Permission role lain tidak ikut terbawa:
                ->where('auth.can.users.assign-role', false)
                ->where('auth.can.questions.create', false)
            );
    }

    public function test_permission_is_checked_not_the_role_name(): void
    {
        // Guru yang permission dashboard.view-nya dicabut dari role-nya
        // harus tetap 403 — yang diperiksa permission, bukan nama role.
        $teacher = User::factory()->guru()->create();

        Role::findByName('guru')->revokePermissionTo('dashboard.view');

        $this->actingAs($teacher)
            ->get('/dasbor')
            ->assertForbidden();
    }

    public function test_wali_can_also_open_dashboard(): void
    {
        $guardian = User::factory()->wali()->create();

        $this->actingAs($guardian)
            ->get('/dasbor')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('identity/dashboard')
                ->where('auth.user.roles', ['wali'])
                ->where('auth.can.dashboard.view', true)
            );
    }
}
