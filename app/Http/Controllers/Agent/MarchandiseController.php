<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Marchand\MarchandiseController as MarchandiseDuMarchand;
use App\Models\Categorie;
use App\Models\Journal;
use App\Models\Marchand;
use App\Models\Marchandise;
use App\Models\Unite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Saisie des marchandises par un agent ou la direction pour le compte d'un marchand (VIT-06). */
class MarchandiseController extends Controller
{
    public function index(Marchand $marchand): View
    {
        return view('agent.marchandises', [
            'marchand' => $marchand->load('categories'),
            'marchandises' => $marchand->marchandises()->with(['categorie', 'unite'])->orderBy('designation')->get(),
            'categories' => Categorie::actifs()->racines()->with(['enfants' => fn ($q) => $q->where('actif', true)])->get(),
            'unites' => Unite::actifs()->get(),
        ]);
    }

    public function store(Request $request, Marchand $marchand): RedirectResponse
    {
        $donnees = $request->validate(MarchandiseDuMarchand::regles($marchand), MarchandiseDuMarchand::messages());
        unset($donnees['photo']);

        $marchandise = new Marchandise($donnees);
        $marchandise->marchand_id = $marchand->id;
        $marchandise->visible = true;
        $marchandise->disponible = true;
        $marchandise->premiere_necessite = (bool) Categorie::find($donnees['categorie_id'])?->premiere_necessite;
        $marchandise->save();

        Journal::ecrire('modification', $marchand, 'Ajout de « '.$marchandise->designation.' » à la vitrine de « '.$marchand->nom_commercial.' »');

        return back()->with('succes', '« '.$marchandise->designation.' » ajoutée.');
    }

    public function destroy(Marchand $marchand, Marchandise $marchandise): RedirectResponse
    {
        abort_unless($marchandise->marchand_id === $marchand->id, 404);
        $marchandise->delete();
        Journal::ecrire('modification', $marchand, 'Retrait de « '.$marchandise->designation.' » de la vitrine de « '.$marchand->nom_commercial.' »');

        return back()->with('succes', 'Marchandise retirée.');
    }
}
