<?php

namespace App\Http\Controllers\Direction;

use App\Enums\StatutMarchand;
use App\Http\Controllers\Controller;
use App\Models\Marchand;
use Illuminate\View\View;

/** File des inscriptions et des changements d'emplacement à valider (INS-06). */
class ValidationController extends Controller
{
    public function index(): View
    {
        return view('direction.validations', [
            'inscriptions' => Marchand::where('statut', StatutMarchand::EnAttente->value)
                ->with(['user', 'zone', 'categories'])->oldest()->get(),
            'emplacements' => Marchand::where('emplacement_a_valider', true)
                ->where('statut', '!=', StatutMarchand::EnAttente->value)
                ->with(['user', 'zone'])->oldest('updated_at')->get(),
        ]);
    }
}
