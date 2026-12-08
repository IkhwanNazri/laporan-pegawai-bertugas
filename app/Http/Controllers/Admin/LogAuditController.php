<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Paparan jejak audit (superadmin sahaja). Baca sahaja: tiada tindakan ubah atau padam.
 */
class LogAuditController extends Controller
{
    public function index(Request $request)
    {
        $tapis = [
            'dari' => $request->date('dari')?->format('Y-m-d') ?? '',
            'hingga' => $request->date('hingga')?->format('Y-m-d') ?? '',
            'modul' => array_key_exists($request->input('modul'), LogAudit::LABEL_MODUL) ? $request->input('modul') : '',
            'tindakan' => array_key_exists($request->input('tindakan'), LogAudit::LABEL_TINDAKAN) ? $request->input('tindakan') : '',
            'carian' => trim((string) $request->input('carian', '')),
        ];

        $logs = LogAudit::query()
            ->when($tapis['dari'], fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($tapis['hingga'], fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($tapis['modul'], fn ($q, $m) => $q->where('modul', $m))
            ->when($tapis['tindakan'], fn ($q, $t) => $q->where('tindakan', $t))
            ->when($tapis['carian'], fn ($q, $c) => $q->where(fn ($w) => $w
                ->where('nama_pengguna', 'like', "%{$c}%")
                ->orWhere('keterangan', 'like', "%{$c}%")
                ->orWhere('ip', 'like', "%{$c}%")))
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (LogAudit $l) => [
                'id' => $l->id,
                'masa' => $l->created_at?->timezone('Asia/Kuala_Lumpur')->format('d/m/Y h:i:s A'),
                'nama_pengguna' => $l->nama_pengguna ?? '-',
                'peranan' => $l->peranan,
                'tindakan' => $l->tindakan,
                'modul' => $l->modul,
                'keterangan' => $l->keterangan,
                'subjek' => $l->subjek_jenis ? "{$l->subjek_jenis} #{$l->subjek_id}" : null,
                'nilai_lama' => $l->nilai_lama,
                'nilai_baru' => $l->nilai_baru,
                'ip' => $l->ip,
                'user_agent' => $l->user_agent,
            ]);

        return Inertia::render('Admin/LogAudit/Index', [
            'logs' => $logs,
            'tapis' => $tapis,
            'labelModul' => LogAudit::LABEL_MODUL,
            'labelTindakan' => LogAudit::LABEL_TINDAKAN,
        ]);
    }
}
