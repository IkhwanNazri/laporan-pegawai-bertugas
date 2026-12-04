<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    /**
     * Penggunaan: role:superadmin  atau  role:superadmin,admin (salah satu)
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Semak jika pengguna belum log masuk atau peranan (role) tidak sepadan
        if (!Auth::check() || ! in_array(Auth::user()->role, $roles, true)) {
            // Halang akses dan tunjuk ralat 403 (Forbidden)
            abort(403, 'Maaf, anda tidak mempunyai kebenaran untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}