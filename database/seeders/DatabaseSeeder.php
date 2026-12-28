<?php

namespace Database\Seeders;

use Database\Seeders\Identity\RolePermissionSeeder;
use Illuminate\Database\Seeder;

/**
 * Orkestrasi seeder. Urutan pemanggilan mengikuti konvensi keterbacaan
 * (Identity lebih dulu, lalu konteks mengikuti nomor modul) — karena
 * semua seeder idempotent dan aditif, urutannya tidak menentukan hasil.
 *
 * CATATAN PENGGABUNGAN: berkas ini menimpa versi starter kit.
 * Setiap modul yang selesai menambahkan satu panggilan seeder
 * permission konteksnya ke daftar di bawah (dan seeder data bila ada).
 * DemoUserSeeder sengaja TIDAK dipanggil di sini (khusus non-produksi,
 * dijalankan eksplisit via --class).
 */
class DatabaseSeeder extends Seeder
{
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
