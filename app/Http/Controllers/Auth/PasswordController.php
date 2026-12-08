<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', PengaktifanController::peraturanKataLaluan(), 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'Kata laluan semasa tidak tepat.',
            'password.different' => 'Kata laluan baharu mesti berbeza daripada kata laluan semasa.',
            ...PengaktifanController::mesejKataLaluan(),
        ]);

        $user = $request->user();
        User::tanpaAudit(fn () => $user->tetapkanKataLaluan($validated['password']));
        LogAudit::rekod('tukar_kata_laluan', 'auth', 'Kata laluan ditukar oleh pengguna.', $user);

        return back()->with('status', 'password-updated');
    }
}
