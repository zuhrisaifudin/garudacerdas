<?php

namespace Database\Seeders;

use Database\Seeders\Identity\RolePermissionSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Database\Seeds\WithoutModelEvents;

/**
 * Orkestrasi seeder. Trait WithoutModelEvents bawaan starter dipertahankan:
 * RolePermissionSeeder mengosongkan cache Spatie secara eksplisit di dua
 * titik, sehingga aman di dalam trait ini (panduan seeding Spatie v8).
 *
 * Urutan pemanggilan mengikuti konvensi keterbacaan (Identity lebih dulu,
 * lalu konteks mengikuti nomor modul) — karena semua seeder idempotent
 * dan aditif, urutannya tidak menentukan hasil. Setiap modul yang selesai
 * menambahkan satu panggilan seeder permission konteksnya di bawah.
 * DemoUserSeeder sengaja TIDAK dipanggil di sini (khusus non-produksi,
 * dijalankan eksplisit via --class). Baris pembuatan akun `Test User`
 * bawaan starter dihapus — akun contoh resmi adalah DemoUserSeeder.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            // Curriculum\CurriculumPermissionSeeder::class,     // Modul 03
            // QuestionBank\QuestionBankPermissionSeeder::class, // Modul 04–06
            // Commerce\CommercePermissionSeeder::class,         // Modul 07
            // Assessment\AssessmentPermissionSeeder::class,     // Modul 08, diperluas 10
            // Learning\LearningPermissionSeeder::class,         // Modul 12
            // PartnerServices\PartnerServicesPermissionSeeder::class, // Modul 13, diperluas 14
            // Finance\FinancePermissionSeeder::class,           // Modul 15
            // Operations\OperationsPermissionSeeder::class,     // Modul 16
        ]);
    }
}
