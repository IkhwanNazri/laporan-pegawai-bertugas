<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotaTugasan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** Papan nota tugasan Superadmin (sticky note): cipta, edit, tukar status, padam. */
class NotaTugasanController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Admin/NotaTugasan/Index', [
            'nota' => NotaTugasan::where('user_id', $request->user()->id)->latest('updated_at')->get()
                ->map(fn (NotaTugasan $n) => [
                    ...$n->only(['id', 'tajuk', 'butiran', 'status', 'warna']),
                    'dikemas_kini' => $n->updated_at?->locale('ms')->diffForHumans(),
                    'siap_pada' => $n->siap_pada?->format('d/m/Y h:i A'),
                ]),
            'pilihan' => ['status' => NotaTugasan::STATUS, 'warna' => NotaTugasan::WARNA],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->sahkan($request);
        $request->user()->hasMany(NotaTugasan::class)->create([...$data, 'siap_pada' => $data['status'] === 'siap' ? now() : null]);

        return back()->with('success', 'Nota ditambah.');
    }

    public function update(Request $request, NotaTugasan $nota)
    {
        $this->milik($request, $nota);
        $data = $this->sahkan($request, separa: true);
        if (isset($data['status'])) {
            $data['siap_pada'] = $data['status'] === 'siap' ? ($nota->siap_pada ?? now()) : null;
        }
        $nota->update($data);

        return back();
    }

    public function destroy(Request $request, NotaTugasan $nota)
    {
        $this->milik($request, $nota);
        $nota->delete();

        return back()->with('success', 'Nota dipadam.');
    }

    private function sahkan(Request $request, bool $separa = false): array
    {
        $wajib = $separa ? 'sometimes' : 'required';

        return $request->validate([
            'tajuk' => [$wajib, 'string', 'max:120'],
            'butiran' => ['nullable', 'string', 'max:2000'],
            'status' => [$wajib, Rule::in(NotaTugasan::STATUS)],
            'warna' => [$wajib, Rule::in(NotaTugasan::WARNA)],
        ]);
    }

    private function milik(Request $request, NotaTugasan $nota): void
    {
        abort_unless($nota->user_id === $request->user()->id, 403);
    }
}
