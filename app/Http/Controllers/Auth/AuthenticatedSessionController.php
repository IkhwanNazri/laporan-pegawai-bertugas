<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'status' => session('status'),
            'statusRalat' => session('status_ralat'),
            // Diisi oleh halaman "Salin kata laluan" (ikon salin dalam e-mel pengaktifan)
            'noIcAwal' => session()->pull('no_ic_login'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse|\Symfony\Component\HttpFoundation\Response
    {
        // Tukar akaun: tamatkan sesi akaun lama supaya tidak bercampur
        if (Auth::check()) {
            LogAudit::rekod('log_keluar', 'auth', 'Log keluar automatik (log masuk akaun lain).', Auth::user());
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $request->authenticate();

        $request->session()->regenerate();

        LogAudit::rekod('log_masuk', 'auth', 'Log masuk.', Auth::user());

        // Modal amaran kata laluan dipaparkan sekali selepas setiap log masuk (dibaca oleh HandleInertiaRequests)
        $request->session()->put('amaran_kata_laluan_popup', true);

        $url = redirect()->intended(route('dashboard', absolute: false))->getTargetUrl();

        // Muat penuh halaman selepas log masuk, kerana destinasi mungkin page Blade.
        return Inertia::location($url);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        LogAudit::rekod('log_keluar', 'auth', 'Log keluar.', Auth::user());

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
