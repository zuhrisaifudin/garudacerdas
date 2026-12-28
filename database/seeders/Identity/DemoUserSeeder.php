<?php

namespace Database\Seeders\Identity;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Satu akun contoh per role untuk QA manual & verifikasi 403.
 *
 * Pengaman berlapis:
 * 1. Menolak berjalan pada environment production.
 * 2. TIDAK PERNAH dipanggil dari DatabaseSeeder — jalankan eksplisit:
 *      php artisan db:seed --class=DemoUserSeeder
 *    hanya di mesin lokal/staging.
 * Kata sandi demo `password` dan domain `.test` hanya wajar karena
 * lingkungan non-produksi. Akun demo ditandai terverifikasi agar juga
 * lolos grup route `verified` bawaan starter kit Fortify.
 */
class DemoUserSeeder extends Seeder
{
    /**
     * email => role.
     *
     * @var array<string, string>
     */
    private const DEMO_USERS = [
        'super-admin@garudacerdas.test' => 'super-admin',
        'admin@garudacerdas.test' => 'admin',
        'koordinator@garudacerdas.test' => 'koordinator',
        'guru@garudacerdas.test' => 'guru',
        'ahli-mapel@garudacerdas.test' => 'ahli-mapel',
        'psikolog@garudacerdas.test' => 'psikolog',
        'siswa@garudacerdas.test' => 'siswa',
        'wali@garudacerdas.test' => 'wali',
        'operator-sekolah@garudacerdas.test' => 'operator-sekolah',
        'tutor@garudacerdas.test' => 'tutor',
        'proktor@garudacerdas.test' => 'proktor',
        'bendahara@garudacerdas.test' => 'bendahara',
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoUserSeeder tidak boleh dijalankan di production.');

            return;
        }

        foreach (self::DEMO_USERS as $email => $role) {
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => 'Demo '.$role,
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ],
            );
            // Kepemilikan akun demo sepenuhnya milik seeder ini — sync aman di sini.
            $user->syncRoles([$role]);
        }
    }
}
