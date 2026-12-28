<?php

namespace App\Http\Middleware;

use App\Application\Identity\Queries\GetCurrentUserPermissions;
use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Membagikan `auth` (pengguna + peta can) ke semua respons Inertia
 * dari satu sumber: query GetCurrentUserPermissions.
 *
 * CATATAN PENGGABUNGAN: berkas ini menimpa versi starter kit.
 * Starter kit resmi umumnya hanya membagikan sedikit prop bawaan
 * (mis. nama aplikasi) — periksa versi scaffold Anda dan gabungkan
 * prop bawaannya ke share() di bawah bila ada, sebelum menimpa.
 * Prop `auth` di sini menggantikan bentuk bawaan starter dengan
 * bentuk kontrak Modul 01 (user: {id,name,email,roles}, can: peta).
 *
 * `can` hanya mengendalikan tampilan (menu/tombol). Pengamanan
 * sebenarnya adalah middleware `can:` dan Policy di server.
 */
class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => function (Request $request) {
                $user = $request->user();

                if ($user === null) {
                    return ['user' => null, 'can' => []];
                }

                $data = app(GetCurrentUserPermissions::class)
                    ->handle((int) $user->getAuthIdentifier());

                if ($data === null) {
                    return ['user' => null, 'can' => []];
                }

                return [
                    'user' => [
                        'id' => $data->id,
                        'name' => $data->name,
                        'email' => $data->email,
                        'roles' => $data->roles,
                    ],
                    'can' => $data->can,
                ];
            },
        ];
    }
}
