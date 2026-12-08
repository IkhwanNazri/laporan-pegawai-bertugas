<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Kata laluan sementara (dijana sistem / reset Pentadbir): tidak perlu taip kata laluan semasa,
        // kerana pengguna jarang mengingatinya. Kata laluan pilihan sendiri masih perlu disahkan.
        $sementara = $user->kata_laluan_dijana || $user->wajib_tukar_kata_laluan;

        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => $sementara ? ['nullable'] : ['required', 'current_password'],
            'password' => ['required', PengaktifanController::peraturanKataLaluan(), 'confirmed'],
        ], [
            'current_password.required' => 'Sila masukkan kata laluan semasa.',
            'current_password.current_password' => 'Kata laluan semasa tidak tepat.',
            ...PengaktifanController::mesejKataLaluan(),
        ]);

        if (Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => 'Kata laluan baharu mesti berbeza daripada kata laluan semasa.'])
                ->errorBag('updatePassword');
        }

        User::tanpaAudit(fn () => $user->tetapkanKataLaluan($validated['password']));
        LogAudit::rekod('tukar_kata_laluan', 'auth', 'Kata laluan ditukar oleh pengguna.', $user);

        return back()->with('status', 'password-updated');
    }
}
