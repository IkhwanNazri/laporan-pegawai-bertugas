<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengguna dengan kata laluan sementara (reset oleh Pentadbir) atau kata laluan
 * yang sudah tamat tempoh mesti menukar kata laluan sebelum menggunakan sistem.
 */
class PastikanKataLaluanSah
{
    /** Laluan yang masih dibenarkan semasa wajib tukar kata laluan */
    private const DIBENARKAN = ['profile.edit', 'password.update', 'logout', 'login', 'notifikasi.terkini'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->mestiTukarKataLaluan() || $request->routeIs(...self::DIBENARKAN) || $request->routeIs('akaun.*')) {
            return $next($request);
        }

        return redirect()->route('profile.edit')->with('error', $user->wajib_tukar_kata_laluan
            ? 'Anda menggunakan kata laluan sementara. Sila tukar kata laluan sebelum meneruskan.'
            : 'Kata laluan anda telah tamat tempoh. Sila tukar kata laluan sebelum meneruskan.');
    }
}
