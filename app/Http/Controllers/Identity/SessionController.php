<?php

namespace App\Http\Controllers\Identity;

use Inertia\Inertia;
use Inertia\Response;

class SessionController
{
    public function __invoke(): Response
    {
        return Inertia::render('identity/dashboard');
    }
}
