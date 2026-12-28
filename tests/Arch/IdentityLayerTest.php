<?php

namespace Tests\Arch;

use Tests\TestCase;

/**
 * Penjaga batas lapisan Modul 01 (berbasis isi berkas, tanpa dependensi
 * arch-test tambahan). Sengaja ditulis sebagai kelas PHPUnit yang
 * meng-extend Tests\TestCase — bukan Pest `it()` — karena tests/Pest.php
 * starter hanya mengikat RefreshDatabase untuk direktori tests/Feature;
 * test arsitektur ini tidak butuh database, cukup membaca berkas sumber
 * relatif terhadap __DIR__.
 *
 * - Domain/Identity tidak menarik Illuminate sama sekali.
 * - Application/Identity tidak mengetahui model Spatie.
 * - Controller HTTP Identity tidak berbicara langsung dengan Spatie.
 */
class IdentityLayerTest extends TestCase
{
    public function test_domain_identity_has_no_illuminate_dependency(): void
    {
        foreach ($this->phpFiles(realpath(__DIR__.'/../../app/Domain/Identity')) as $file) {
            $this->assertStringNotContainsString(
                'Illuminate\\',
                file_get_contents($file),
                'Domain/Identity harus PHP murni: '.$file,
            );
        }
    }

    public function test_application_identity_does_not_know_spatie_models(): void
    {
        foreach ($this->phpFiles(realpath(__DIR__.'/../../app/Application/Identity')) as $file) {
            $this->assertStringNotContainsString(
                'Spatie\\Permission\\Models',
                file_get_contents($file),
                'Application hanya boleh mengenal kontrak PermissionProvider: '.$file,
            );
        }
    }

    public function test_http_identity_controllers_do_not_call_spatie_directly(): void
    {
        foreach ($this->phpFiles(realpath(__DIR__.'/../../app/Http/Controllers/Identity')) as $file) {
            $this->assertStringNotContainsString(
                'Spatie\\',
                file_get_contents($file),
                'Controller harus memanggil Application, bukan Spatie: '.$file,
            );
        }
    }

    /**
     * @return list<string>
     */
    private function phpFiles(string $directory): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        $this->assertNotEmpty($files, "Tidak ada berkas PHP di {$directory}.");

        return $files;
    }
}
