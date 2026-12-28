<?php

namespace App\Http\Controllers\Identity;

use App\Application\Identity\Queries\GetCurrentUserPermissions;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * GET /dasbor — halaman muka pengguna login (Modul 01).
 *
 * Route dijaga middleware `auth` + `can:dashboard.view`
 * (routes/web/identity.php), sehingga controller ini hanya
 * pernah dijalankan untuk pengguna berizin. Route starter
 * `/dashboard` tetap hidup berdampingan (keputusan D3 dokumen
 * development phase) dan tidak diubah oleh modul ini.
 */
class SessionController extends Controller
{
    public function __invoke(Request $request, GetCurrentUserPermissions $query): Response
    {
        $data = $query->handle((int) $request->user()->getKey());

        return Inertia::render('identity/dashboard', [
            'currentUser' => $data?->toArray(),
        ]);
    }
}
