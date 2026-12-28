<?php

namespace App\Http\Middleware;

use App\Application\Identity\Queries\GetCurrentUserPermissions;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        // Modul 01 (Identity): satu query Application untuk roles + peta can.
        // Bentuk auth.user bawaan starter dipertahankan utuh; `roles` pada
        // user dan `can` pada auth ditambahkan secara aditif. `can` hanya
        // pengendali tampilan — pengamanan sebenarnya middleware/Policy.
        $data = $user === null
            ? null
            : app(GetCurrentUserPermissions::class)->handle((int) $user->getKey());

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user === null || $data === null
                    ? $user
                    : [...$user->toArray(), 'roles' => $data->roles],
                'can' => $data?->can ?? [],
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
