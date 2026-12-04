<?php

namespace App\Http\Controllers\Direction;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Marche;
use App\Models\Synonyme;
use App\Services\Catalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Dictionnaire de synonymes et de noms en langues locales (REC-07, DIR-10). */
class SynonymeController extends Controller
{
    public function index(Request $request): View
    {
        $essai = trim((string) $request->input('essai', ''));

        return view('direction.synonymes', [
            'synonymes' => Synonyme::where('marche_id', Marche::courant()->id)->orderBy('terme')->get(),
            'essai' => $essai,
            'variantes' => $essai !== '' ? Catalogue::variantes($essai) : [],
            'offres' => $essai !== '' ? Catalogue::offres($essai)->with('marchand')->orderBy('prix')->limit(8)->get() : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $donnees = $this->valider($request);
        $synonyme = Synonyme::create($donnees + ['marche_id' => Marche::courant()->id, 'actif' => true]);
        Journal::ecrire('synonyme', $synonyme, 'Synonyme ajouté : « '.$synonyme->terme.' » = « '.$synonyme->equivalent.' »');

        return back()->with('succes', '« '.$synonyme->terme.' » trouve maintenant « '.$synonyme->equivalent.' », et inversement.');
    }

    public function update(Request $request, Synonyme $synonyme): RedirectResponse
    {
        $avant = $synonyme->only(['terme', 'equivalent']);
        $synonyme->update($this->valider($request));
        Journal::ecrire('synonyme', $synonyme, 'Synonyme modifié : « '.$synonyme->terme.' » = « '.$synonyme->equivalent.' »', $avant, $synonyme->only(['terme', 'equivalent']));

        return back()->with('succes', 'Synonyme enregistré.');
    }

    public function basculer(Synonyme $synonyme): RedirectResponse
    {
        $synonyme->update(['actif' => ! $synonyme->actif]);

        return back()->with('succes', '« '.$synonyme->terme.' » '.($synonyme->actif ? 'réactivé.' : 'désactivé.'));
    }

    public function destroy(Synonyme $synonyme): RedirectResponse
    {
        Journal::ecrire('synonyme', $synonyme, 'Synonyme supprimé : « '.$synonyme->terme.' » = « '.$synonyme->equivalent.' »');
        $synonyme->delete();

        return back()->with('succes', 'Synonyme supprimé.');
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'terme' => ['required', 'string', 'max:60', 'different:equivalent'],
            'equivalent' => ['required', 'string', 'max:60'],
        ], [
            'terme.different' => 'Les deux mots doivent être différents.',
        ], [
            'terme' => 'mot du client',
            'equivalent' => 'mot du marché',
        ]);
    }
}
