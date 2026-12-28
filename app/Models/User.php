<?php

namespace App\Models;

use App\Infrastructure\Identity\Database\UserModel;

/**
 * Pointer tipis ke UserModel (Infrastructure/Identity).
 *
 * Starter kit, config/auth.php, dan factory konvensional mencari model
 * pengguna di App\Models\User — kelas inilah yang mereka temukan,
 * sementara seluruh perilaku (termasuk trait HasRoles Spatie) hidup
 * di UserModel. Jangan menambahkan perilaku di sini.
 */
class User extends UserModel
{
}
