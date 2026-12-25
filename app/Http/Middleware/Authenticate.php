<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        // Yang membuka SPORTA tanpa login disambut halaman depan; tautan ke halaman lain langsung ke form login.
        return $request->expectsJson() ? null : route($request->is('/') ? 'beranda' : 'login');
    }
}
