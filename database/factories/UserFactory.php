<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Factory pengguna starter kit + factory states per role (Modul 01).
 *
 * State per role menetapkan role pada afterCreating memakai daftar nama
 * yang sama dengan matriks kanonis Modul 01 §5.3 — satu sumber nama untuk
 * seeder dan factory. Prasyarat: RolePermissionSeeder sudah dijalankan
 * (assignRole melempar RoleDoesNotExist bila role belum ada); test Modul 01
 * menjalankannya di setUp.
 *
 * CATATAN PENGGABUNGAN: berkas ini menimpa factory starter kit; definisi
 * dasar di bawah sama dengan bawaan starter (email unik, password
 * ter-hash 'password', remember_token) — periksa scaffold Anda bila
 * definisi bawaannya berbeda.
 *
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function superAdmin(): static
    {
        return $this->withRole('super-admin');
    }

    public function admin(): static
    {
        return $this->withRole('admin');
    }

    public function koordinator(): static
    {
        return $this->withRole('koordinator');
    }

    public function guru(): static
    {
        return $this->withRole('guru');
    }

    public function ahliMapel(): static
    {
        return $this->withRole('ahli-mapel');
    }

    public function psikolog(): static
    {
        return $this->withRole('psikolog');
    }

    public function siswa(): static
    {
        return $this->withRole('siswa');
    }

    public function wali(): static
    {
        return $this->withRole('wali');
    }

    public function operatorSekolah(): static
    {
        return $this->withRole('operator-sekolah');
    }

    public function tutor(): static
    {
        return $this->withRole('tutor');
    }

    public function proktor(): static
    {
        return $this->withRole('proktor');
    }

    public function bendahara(): static
    {
        return $this->withRole('bendahara');
    }

    /**
     * Satu nama role untuk semua state di atas — daftar role kanonis
     * tetap milik matriks Modul 01 §5.3 / RolePermissionSeeder.
     */
    private function withRole(string $role): static
    {
        return $this->afterCreating(function (User $user) use ($role): void {
            $user->assignRole($role);
        });
    }
}
