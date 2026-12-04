<?php

namespace App\Http\Controllers\Direction;

use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\Journal;
use App\Models\Marche;
use App\Models\Zone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Annonces de la direction aux marchands : fermeture, réunion, information (DIR-13). */
class AnnonceController extends Controller
{
    public function index(): View
    {
        $annonces = Annonce::where('marche_id', Marche::courant()->id)
            ->with(['zone', 'auteur'])->withCount('lectures')
            ->orderByDesc('debut_le')->orderByDesc('id')->paginate(20);

        $annonces->getCollection()->each(fn (Annonce $a) => $a->setAttribute('visees', $a->marchandsVises()->count()));

        return view('direction.annonces.index', compact('annonces'));
    }

    public function create(): View
    {
        return view('direction.annonces.form', [
            'annonce' => new Annonce(['type' => 'information', 'debut_le' => today()]),
            'zones' => $this->zones(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $annonce = new Annonce($this->valider($request));
        $annonce->marche_id = Marche::courant()->id;
        $annonce->cree_par = $request->user()->id;
        $annonce->save();

        $prevenus = $annonce->diffuser();
        Journal::ecrire('annonce', $annonce, 'Annonce publiée : « '.$annonce->titre.' »');

        $message = $annonce->debut_le->isFuture()
            ? 'Annonce programmée : les marchands seront prévenus le '.$annonce->debut_le->translatedFormat('j F').'.'
            : 'Annonce publiée : '.$prevenus.' marchand'.($prevenus > 1 ? 's' : '').' prévenu'.($prevenus > 1 ? 's' : '').' dans leur espace'.($annonce->par_sms ? ' et par SMS.' : '.');

        return redirect()->route('direction.annonces.index')->with('succes', $message);
    }

    public function edit(Annonce $annonce): View
    {
        return view('direction.annonces.form', ['annonce' => $annonce, 'zones' => $this->zones()]);
    }

    public function update(Request $request, Annonce $annonce): RedirectResponse
    {
        $annonce->update($this->valider($request, $annonce));
        Journal::ecrire('annonce', $annonce, 'Annonce modifiée : « '.$annonce->titre.' »');

        return redirect()->route('direction.annonces.index')->with('succes', 'Annonce « '.$annonce->titre.' » enregistrée.');
    }

    public function destroy(Annonce $annonce): RedirectResponse
    {
        $titre = $annonce->titre;
        $annonce->delete();
        Journal::ecrire('annonce', null, 'Annonce retirée : « '.$titre.' »');

        return redirect()->route('direction.annonces.index')->with('succes', 'Annonce « '.$titre.' » retirée.');
    }

    private function valider(Request $request, ?Annonce $annonce = null): array
    {
        $donnees = $request->validate([
            'type' => ['required', Rule::in(array_keys(Annonce::TYPES))],
            'titre' => ['required', 'string', 'max:120'],
            'texte' => ['required', 'string', 'max:2000'],
            'debut_le' => ['required', 'date'],
            'fin_le' => ['nullable', 'date', 'after_or_equal:debut_le'],
            'zone_id' => ['nullable', 'integer', Rule::exists('zones', 'id')->where('marche_id', Marche::courant()->id)],
        ], [
            'titre.required' => 'Donnez un titre à l\'annonce.',
            'texte.required' => 'Écrivez le texte de l\'annonce.',
            'fin_le.after_or_equal' => 'La fin de l\'annonce ne peut pas précéder son début.',
        ]);
        $donnees['publique'] = $request->boolean('publique');
        // Le SMS ne part qu'à la publication : on ne renvoie pas de SMS en modifiant l'annonce.
        $donnees['par_sms'] = $annonce?->par_sms ?? $request->boolean('par_sms');

        return $donnees;
    }

    private function zones()
    {
        return Zone::where('marche_id', Marche::courant()->id)->where('actif', true)->orderBy('ordre')->orderBy('nom')->get();
    }
}
