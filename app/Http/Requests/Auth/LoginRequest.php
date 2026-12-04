<?php

namespace App\Http\Requests\Auth;

use App\Models\Pegawai;
use App\Models\Personel;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /** Role yang dibenarkan log masuk melalui tab Pentadbir. */
    public const PENTADBIR_ROLES = ['superadmin', 'admin', 'pegawai_keselamatan_aras'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'no_ic' => ['required', 'string', 'max:20'],
            'mode' => ['nullable', 'in:pengguna,pentadbir'],
            'password' => ['required_if:mode,pentadbir', 'nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'no_ic.required' => 'Sila masukkan No. Kad Pengenalan.',
            'password.required_if' => 'Sila masukkan kata laluan.',
        ];
    }

    /**
     * Log masuk guna No. KP sahaja.
     * 1. Cari dalam DB personel (jadual pegawais).
     * 2. Jika belum ada dalam users sistem ini, cipta secara automatik.
     * 3. Akaun sedia ada dalam users (cth. superadmin) masih boleh log masuk.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if ($this->input('mode') === 'pentadbir') {
            $this->authenticatePentadbir();

            return;
        }

        $noIc = $this->noIc();
        $pegawai = Personel::where('nokp', $noIc)->first();

        if ($pegawai && (int) $pegawai->stat_pegawai !== 1) {
            $this->fail('Akaun pegawai ini tidak aktif.');
        }

        $user = User::where('no_ic', $noIc)->first();

        // Gred 48 ke atas (bukan SUB) tidak bertugas, jadi tiada akaun baru dicipta.
        // Yang sudah ada akaun (cth. dilantik PKA) masih boleh log masuk.
        if (! $user && $pegawai
            && Pegawai::kategoriUntuk($pegawai->jawatan, $pegawai->gred) === Pegawai::KATEGORI_DIKECUALIKAN) {
            $this->fail('Pegawai gred 48 ke atas dikecualikan daripada tugas Pegawai Bertugas dan tidak memerlukan akaun. Hubungi PKA bahagian anda jika anda dilantik.');
        }

        // Kali pertama login: cipta akaun dengan role & bahagian ikut data personel.
        // Selepas itu role tidak diubah lagi, supaya superadmin boleh tukar secara manual.
        if (! $user && $pegawai) {
            $user = User::create([
                'name' => $pegawai->name,
                'no_ic' => $noIc,
                'password' => Str::random(40), // tidak digunakan, login tanpa kata laluan
                'role' => $pegawai->roleSistem(),
                'bahagian_id' => $pegawai->bahagianSistem()?->id,
            ]);
        }

        // Akaun lama yang belum ada bahagian: isi dari personel.
        if ($user && $pegawai && ! $user->bahagian_id) {
            $user->update(['bahagian_id' => $pegawai->bahagianSistem()?->id]);
        }

        if (! $user) {
            $this->fail('No. KP tidak dijumpai dalam rekod pegawai.');
        }

        // Admin wajib guna kata laluan (tab Pentadbir)
        if ($user->role === 'admin') {
            $this->fail('Akaun Admin perlu log masuk melalui tab Pentadbir dengan kata laluan.');
        }

        Auth::login($user, $this->boolean('remember'));

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Log masuk Pentadbir: No. KP + kata laluan, hanya untuk PKA dan superadmin.
     *
     * @throws ValidationException
     */
    private function authenticatePentadbir(): void
    {
        $user = User::where('no_ic', $this->noIc())->first();

        if (! $user || ! Hash::check((string) $this->input('password'), $user->password)) {
            $this->fail('No. KP atau kata laluan tidak sah.');
        }

        if (! in_array($user->role, self::PENTADBIR_ROLES, true)) {
            $this->fail('Log masuk Pentadbir hanya untuk Superadmin, Admin dan PKA. Sila guna tab Pengguna.');
        }

        Auth::login($user, $this->boolean('remember'));

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Buang sengkang / ruang kosong: 900101-01-1234 -> 900101011234
     */
    private function noIc(): string
    {
        return preg_replace('/[^0-9A-Za-z]/', '', (string) $this->input('no_ic'));
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        RateLimiter::hit($this->throttleKey());

        throw ValidationException::withMessages(['no_ic' => $message]);
    }

    /**
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'no_ic' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate($this->noIc().'|'.$this->ip());
    }
}
