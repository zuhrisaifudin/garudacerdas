<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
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
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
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

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | State per role — Modul 01 (Identity)
    |--------------------------------------------------------------------------
    | Nama role sama dengan matriks kanonis dokumen Modul 01 §5.3.
    | Prasyarat: RolePermissionSeeder sudah dijalankan (assignRole
    | melempar RoleDoesNotExist bila role belum ada); test Modul 01
    | menjalankannya di beforeEach.
    */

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
