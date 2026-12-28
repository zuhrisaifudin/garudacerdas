<?php

namespace App\Infrastructure\Identity\Database;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Model Eloquent tabel `users` — satu-satunya tempat trait HasRoles dipasang.
 *
 * Catatan factory: HasFactory memetakan nama factory dari namespace model.
 * Karena model ini tidak berada di App\Models, pembuatan lewat factory
 * dilakukan dari App\Models\User (pointer tipis yang mewarisi kelas ini),
 * yang terpetakan normal ke Database\Factories\UserFactory.
 */
class UserModel extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable;

    protected $table = 'users';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
