<?php

namespace App\Http\Controllers\Direction;

use App\Enums\StatutMarchand;
use App\Http\Controllers\Controller;
use App\Models\Marchand;
use App\Services\Doublons;
use Illuminate\View\View;

/** File des inscriptions et des changements d'emplacement à valider (INS-06). */
class ValidationController extends Controller
{
    public function index(): View
    {
        $inscriptions = Marchand::where('statut', StatutMarchand::EnAttente->value)
            ->with(['user', 'zone', 'categories'])->oldest()->get();
        // INS-08 : une auto-inscription qui ressemble à un marchand déjà inscrit est signalée.
        $inscriptions->each(fn (Marchand $m) => $m->setAttribute('doublons', Doublons::pourMarchand($m)));

        return view('direction.validations', [
            'inscriptions' => $inscriptions,
            'emplacements' => Marchand::where('emplacement_a_valider', true)
                ->where('statut', '!=', StatutMarchand::EnAttente->value)
                ->with(['user', 'zone'])->oldest('updated_at')->get(),
        ]);
    }
}
