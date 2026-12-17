<?php

namespace App\Http\Middleware;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
                'personel' => fn () => ($p = $request->user()?->personel) ? [
                    ...$p->only(['name', 'nokp', 'jawatan', 'gred', 'kategori', 'email', 'tel', 'tel_bimbit']),
                    'bahagian' => $p->bahagian?->nama_bahagian,
                ] : null,
            ],
            // Amaran kata laluan hampir / sudah tamat tempoh (null = tiada amaran)
            'kataLaluan' => function () use ($request) {
                $user = $request->user();
                if (! $user) {
                    return null;
                }
                $baki = $user->bakiHariKataLaluan();

                // Halaman pertama selepas log masuk: buka modal amaran (sekali bagi setiap log masuk)
                $popup = (bool) $request->session()->pull('amaran_kata_laluan_popup', false);

                // Kata laluan dijana sistem: sentiasa diingatkan sehingga ditukar
                return $user->wajib_tukar_kata_laluan || $user->kata_laluan_dijana || $baki <= User::AMARAN_KATA_LALUAN_HARI
                    ? [
                        'baki' => $baki,
                        'tamat' => $user->kata_laluan_tamat_pada?->format('d/m/Y'),
                        'sementara' => $user->wajib_tukar_kata_laluan,
                        'dijana' => $user->kata_laluan_dijana,
                        'popup' => $popup,
                    ]
                    : null;
            },
            // Lencana sidebar PPKJ: bilangan laporan di Isu & Aduan bahagian sendiri
            'bilIsuPpkj' => function () use ($request) {
                $user = $request->user();
                if ($user?->role !== 'penolong_pegawai_keselamatan_jabatan' || ! $user->bahagian_id) {
                    return 0;
                }

                return \App\Http\Controllers\ppkj\PengesahanController::isuBelumSelesai($user->bahagian_id)->count();
            },
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            // Kad "Aktiviti saya" di sidebar (PKA & Admin): log audit akaun sendiri
            'aktivitiSaya' => function () use ($request) {
                $user = $request->user();
                if (! $user?->bolehTetapan()) {
                    return null;
                }

                return \App\Models\LogAudit::where('user_id', $user->id)
                    ->whereNotIn('tindakan', ['log_masuk_gagal'])
                    ->latest('created_at')->take(2)->get(['tindakan', 'modul', 'keterangan', 'created_at'])
                    ->map(fn ($l) => [
                        'tindakan' => \App\Models\LogAudit::LABEL_TINDAKAN[$l->tindakan] ?? $l->tindakan,
                        'keterangan' => \Illuminate\Support\Str::limit((string) ($l->keterangan ?? ''), 70),
                        'masa' => $l->created_at?->locale('ms')->diffForHumans(),
                    ]);
            },
            'notifications' => fn () => $request->user()?->unreadNotifications()->latest()->take(10)->get() ?? [],
            'unreadCount' => fn () => $request->user()?->unreadNotifications()->count() ?? 0,
        ];
    }
}
