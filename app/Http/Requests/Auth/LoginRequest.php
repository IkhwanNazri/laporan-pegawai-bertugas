<?php

namespace App\Http\Requests\Auth;

use App\Models\LogAudit;
use App\Models\Pegawai;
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
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'no_ic.required' => 'Sila masukkan No. Kad Pengenalan.',
            'password.required' => 'Sila masukkan kata laluan.',
        ];
    }

    /**
     * Log masuk No. KP + kata laluan (semua peranan).
     * Akaun baharu dicipta & diaktifkan melalui pautan e-mel (PengaktifanController).
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $noIc = $this->noIc();
        $pegawai = Pegawai::where('nokp', $noIc)->first();
        $user = User::where('no_ic', $noIc)->first();

        if ($pegawai && ! $pegawai->aktif) {
            $this->fail('Rekod pegawai ini tidak aktif.');
        }

        // Ada dalam rekod pegawai tetapi belum pernah menerima kata laluan
        if ((! $user && $pegawai) || ($user && ! $user->adaKataLaluan())) {
            $this->fail('Akaun anda belum diaktifkan. Klik "Aktifkan akaun" untuk menerima kata laluan melalui e-mel.');
        }

        if (! $user || ! Hash::check((string) $this->input('password'), $user->password)) {
            $this->fail('No. KP atau kata laluan tidak sah.');
        }

        // Log masuk pertama dengan kata laluan dari e-mel = akaun aktif
        if (! $user->sudahAktif()) {
            User::tanpaAudit(fn () => $user->forceFill(['diaktifkan_pada' => now()])->save());
        }

        Auth::login($user, $this->boolean('remember'));

        RateLimiter::clear($this->throttleKey());
    }

    /** 900101011234 -> 9001****1234 (log tidak simpan No. KP penuh bagi cubaan gagal) */
    private static function sorokNoIc(string $noIc): string
    {
        return strlen($noIc) > 8 ? substr($noIc, 0, 4) . str_repeat('*', strlen($noIc) - 8) . substr($noIc, -4) : $noIc;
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

        $noIc = $this->noIc();
        $pengguna = User::where('no_ic', $noIc)->first();
        LogAudit::rekod('log_masuk_gagal', 'auth',
            'No. KP ' . self::sorokNoIc($noIc) . ': ' . $message,
            $pengguna, pengguna: $pengguna);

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
