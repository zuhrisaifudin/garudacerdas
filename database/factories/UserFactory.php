<?php

namespace Database\Factories;

use App\Enums\Identity\PortalRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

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

    public function superAdmin(): static
    {
        return $this->withPortalRole(PortalRole::SuperAdmin);
    }

    public function admin(): static
    {
        return $this->withPortalRole(PortalRole::Admin);
    }

    public function koordinator(): static
    {
        return $this->withPortalRole(PortalRole::Koordinator);
    }

    public function guru(): static
    {
        return $this->withPortalRole(PortalRole::Guru);
    }

    public function ahliMapel(): static
    {
        return $this->withPortalRole(PortalRole::AhliMapel);
    }

    public function psikolog(): static
    {
        return $this->withPortalRole(PortalRole::Psikolog);
    }

    public function siswa(): static
    {
        return $this->withPortalRole(PortalRole::Siswa);
    }

    public function wali(): static
    {
        return $this->withPortalRole(PortalRole::Wali);
    }

    public function operatorSekolah(): static
    {
        return $this->withPortalRole(PortalRole::OperatorSekolah);
    }

    public function tutor(): static
    {
        return $this->withPortalRole(PortalRole::Tutor);
    }

    public function proktor(): static
    {
        return $this->withPortalRole(PortalRole::Proktor);
    }

    public function bendahara(): static
    {
        return $this->withPortalRole(PortalRole::Bendahara);
    }

    private function withPortalRole(PortalRole $role): static
    {
        return $this->afterCreating(function (User $user) use ($role): void {
            $user->assignRole(Role::firstOrCreate(['name' => $role->value, 'guard_name' => 'web']));
        });
    }
}
