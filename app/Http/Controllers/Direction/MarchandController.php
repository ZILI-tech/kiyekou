<?php

namespace App\Http\Controllers\Direction;

use App\Enums\Installation;
use App\Enums\Sexe;
use App\Enums\StatutMarchand;
use App\Http\Controllers\Controller;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\Journal;
use App\Models\Marchand;
use App\Models\Marche;
use App\Models\Secteur;
use App\Models\TypeCommerce;
use App\Models\Vente;
use App\Models\Zone;
use App\Notifications\InscriptionTraitee;
use App\Services\Doublons;
use App\Services\MarchandFormulaire;
use App\Services\MessagesSms;
use App\Services\Sms;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Recensement : liste, fiche, validation, refus, suspension (DIR-03, DIR-04, INS-06). */
class MarchandController extends Controller
{
    public function index(Request $request): View
    {
        return view('direction.marchands.index', [
            'marchands' => $this->filtrer($request)->with(['zone', 'categories', 'user'])->withCount('marchandises')
                ->orderBy('nom_commercial')->paginate(30)->withQueryString(),
            'categories' => Categorie::actifs()->racines()->get(),
            'secteurs' => Secteur::actifs()->get(),
            'types' => TypeCommerce::actifs()->get(),
            'zones' => Zone::actifs()->where('marche_id', Marche::courant()->id)->get(),
            'statuts' => StatutMarchand::cases(),
            'installations' => Installation::cases(),
        ]);
    }

    public function show(Marchand $marchand): View
    {
        $marchand->load(['user', 'zone', 'secteurs', 'types', 'categories', 'inscripteur', 'validateur']);

        return view('direction.marchands.show', [
            'marchand' => $marchand,
            'marchandises' => $marchand->marchandises()->with(['categorie', 'unite'])->orderBy('designation')->get(),
            'commandes' => Commande::where('marchand_id', $marchand->id)->selectRaw('statut, count(*) as nombre')->groupBy('statut')->pluck('nombre', 'statut'),
            'ventesMois' => (int) Vente::where('marchand_id', $marchand->id)->where('vendu_le', '>=', now()->subDays(30))->sum('montant'),
            'journal' => Journal::where('objet_type', 'Marchand')->where('objet_id', $marchand->id)->with('user')->latest('created_at')->limit(20)->get(),
            'doublons' => Doublons::pourMarchand($marchand),
            'visibilite' => $marchand->visites()->where('jour', '>=', now()->subDays(29)->toDateString())->selectRaw('coalesce(sum(vues), 0) as vues, coalesce(sum(apparitions), 0) as apparitions')->first(),
        ]);
    }

    public function valider(Request $request, Marchand $marchand): RedirectResponse
    {
        $marchand->update([
            'statut' => StatutMarchand::Actif,
            'motif_statut' => null,
            'emplacement_a_valider' => false,
            'valide_par' => $request->user()->id,
            'valide_le' => now(),
        ]);
        Journal::ecrire('validation', $marchand, 'Validation de « '.$marchand->nom_commercial.' »');
        $marchand->user->notify(new InscriptionTraitee($marchand));
        Sms::envoyer($marchand->user->telephone, MessagesSms::decisionFiche($marchand), 'inscription');

        return back()->with('succes', '« '.$marchand->nom_commercial.' » est validé : sa vitrine est visible.');
    }

    public function refuser(Request $request, Marchand $marchand): RedirectResponse
    {
        return $this->changerStatut($request, $marchand, StatutMarchand::Refuse, 'refus', 'Refus');
    }

    public function suspendre(Request $request, Marchand $marchand): RedirectResponse
    {
        $reponse = $this->changerStatut($request, $marchand, StatutMarchand::Suspendu, 'suspension', 'Suspension');

        // RG-06 : les commandes ouvertes sont signalées à la direction et, par SMS, aux clients.
        $ouvertes = Commande::where('marchand_id', $marchand->id)->ouvertes()->with('marchand')->get();
        foreach ($ouvertes as $commande) {
            Sms::envoyer($commande->client_telephone, MessagesSms::marchandSuspendu($commande), 'marchand_suspendu');
        }
        if ($ouvertes->isNotEmpty()) {
            session()->flash('erreur', 'Attention : '.$ouvertes->count().' commande(s) de ce marchand restent ouvertes. Les clients ont été prévenus par SMS si les SMS sont activés.');
        }

        return $reponse;
    }

    public function reactiver(Request $request, Marchand $marchand): RedirectResponse
    {
        return $this->valider($request, $marchand);
    }

    public function validerEmplacement(Marchand $marchand): RedirectResponse
    {
        $marchand->update(['emplacement_a_valider' => false]);
        Journal::ecrire('emplacement', $marchand, 'Nouvel emplacement de « '.$marchand->nom_commercial.' » validé');
        $marchand->user->notify(new InscriptionTraitee($marchand, a_traduire('Votre nouvel emplacement est validé.')));

        return back()->with('succes', 'Nouvel emplacement validé.');
    }

    /** Remplace le code secret oublié par un nouveau, montré une seule fois. */
    public function reinitialiserCode(Marchand $marchand): RedirectResponse
    {
        $code = MarchandFormulaire::codeAleatoire();
        $marchand->user->update(['password' => $code]);
        Journal::ecrire('code', $marchand, 'Nouveau code secret pour « '.$marchand->nom_commercial.' »');
        Sms::envoyer($marchand->user->telephone, MessagesSms::identifiants($marchand, $code, nouveauCode: true), 'identifiants', secret: $code);

        return redirect()->route('agent.identifiants', $marchand)->with('code_secret', $code);
    }

    /** Export du recensement avec les filtres de la liste (DIR-08). */
    public function export(Request $request): StreamedResponse
    {
        $marchands = $this->filtrer($request)->with(['user', 'zone', 'secteurs', 'types', 'categories'])->orderBy('nom_commercial')->get();

        return Csv::telecharger('recensement-marchands-'.now()->format('Y-m-d').'.csv', [
            'Nom commercial', 'Nom', 'Prénoms', 'Sexe', 'Téléphone', 'WhatsApp', 'Statut', 'Secteurs', 'Types',
            'Catégories', 'Installation', 'Zone', 'Allée', "N° d'emplacement", 'Repère', 'Latitude', 'Longitude',
            'NIF', 'Inscrit le', 'Validé le',
        ], $marchands->map(fn (Marchand $m) => [
            $m->nom_commercial, $m->user->nom, $m->user->prenoms, $m->sexe->libelle(), tel($m->user->telephone),
            tel($m->whatsapp), $m->statut->libelle(), $m->secteurs->pluck('nom')->implode(', '),
            $m->types->pluck('nom')->implode(', '), $m->categories->pluck('nom')->implode(', '),
            $m->installation->libelle(), $m->zone?->nom, $m->allee, $m->numero_emplacement, $m->repere,
            $m->latitude, $m->longitude, $m->nif, $m->created_at->format('d/m/Y'), $m->valide_le?->format('d/m/Y'),
        ]));
    }

    private function changerStatut(Request $request, Marchand $marchand, StatutMarchand $statut, string $action, string $libelle): RedirectResponse
    {
        $donnees = $request->validate(['motif' => ['required', 'string', 'max:200']], [
            'motif.required' => 'Indiquez le motif : le marchand le verra.',
        ]);
        $marchand->update(['statut' => $statut, 'motif_statut' => $donnees['motif']]);
        Journal::ecrire($action, $marchand, $libelle.' de « '.$marchand->nom_commercial.' » : '.$donnees['motif']);
        $marchand->user->notify(new InscriptionTraitee($marchand));
        Sms::envoyer($marchand->user->telephone, MessagesSms::decisionFiche($marchand), 'inscription');

        return back()->with('succes', $libelle.' enregistré'.($statut === StatutMarchand::Suspendu ? 'e' : '').'.');
    }

    private function filtrer(Request $request): Builder
    {
        $requete = Marchand::query();

        if ($request->filled('q')) {
            $q = '%'.$request->input('q').'%';
            $requete->where(fn (Builder $b) => $b->where('nom_commercial', 'like', $q)
                ->orWhereHas('user', fn (Builder $u) => $u->where('nom', 'like', $q)->orWhere('prenoms', 'like', $q)->orWhere('telephone', 'like', $q)));
        }
        if ($request->filled('statut')) {
            $requete->where('statut', (string) $request->input('statut'));
        }
        if ($request->filled('categorie') && ($categorie = Categorie::find($request->integer('categorie')))) {
            $ids = $categorie->idsAvecEnfants();
            $requete->whereHas('categories', fn (Builder $c) => $c->whereIn('categories.id', $ids));
        }
        if ($request->filled('secteur')) {
            $requete->whereHas('secteurs', fn (Builder $s) => $s->where('secteurs.id', $request->integer('secteur')));
        }
        if ($request->filled('type')) {
            $requete->whereHas('types', fn (Builder $t) => $t->where('types_commerce.id', $request->integer('type')));
        }
        if ($request->filled('zone')) {
            $requete->where('zone_id', $request->integer('zone'));
        }
        if ($request->filled('sexe') && Sexe::tryFrom((string) $request->input('sexe'))) {
            $requete->where('sexe', (string) $request->input('sexe'));
        }
        if ($request->filled('installation') && Installation::tryFrom((string) $request->input('installation'))) {
            $requete->where('installation', (string) $request->input('installation'));
        }
        if ($request->boolean('a_valider')) {
            $requete->where(fn (Builder $b) => $b->where('statut', StatutMarchand::EnAttente->value)->orWhere('emplacement_a_valider', true));
        }

        return $requete;
    }
}
