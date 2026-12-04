<?php

namespace App\Http\Controllers\Agent;

use App\Enums\StatutMarchand;
use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Marchand;
use App\Services\Doublons;
use App\Services\MarchandFormulaire;
use App\Services\MessagesSms;
use App\Services\Sms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Recensement sur le terrain : l'agent inscrit le marchand devant son point de vente.
 * La fiche est active tout de suite (RG-02) et le code secret est remis sur place.
 * La direction utilise les mêmes écrans.
 */
class MarchandController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $marchands = Marchand::query()
            ->when(! $user->estDirection(), fn ($q) => $q->where('inscrit_par', $user->id))
            ->when($request->filled('q'), fn ($q) => $q->where('nom_commercial', 'like', '%'.$request->input('q').'%'))
            ->with(['zone', 'user'])
            ->withCount('marchandises')
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('agent.index', compact('marchands'));
    }

    public function create(): View
    {
        return view('agent.form', MarchandFormulaire::listes() + [
            'marchand' => null,
            'valeurs' => MarchandFormulaire::valeurs(null),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        MarchandFormulaire::normaliser($request);
        $donnees = $request->validate(MarchandFormulaire::regles(), MarchandFormulaire::messages());
        MarchandFormulaire::verifierRepere($donnees);

        // INS-08 : une fiche qui ressemble à un marchand déjà inscrit dans la zone est montrée avant d'enregistrer.
        if (! $request->boolean('doublon_verifie')) {
            $doublons = Doublons::pour($donnees);
            if ($doublons->isNotEmpty()) {
                return back()->withInput()->with('doublons', $doublons->map(fn (Marchand $m) => [
                    'id' => $m->id,
                    'nom_commercial' => $m->nom_commercial,
                    'personne' => $m->user->nom_complet,
                    'telephone' => tel($m->user->telephone),
                    'emplacement' => $m->emplacement(),
                    'statut' => $m->statut->libelle(),
                ])->all());
            }
        }

        $code = MarchandFormulaire::codeAleatoire();
        $marchand = MarchandFormulaire::enregistrer($donnees, $request, null, [
            'statut' => StatutMarchand::Actif,
            'inscrit_par' => $request->user()->id,
            'valide_par' => $request->user()->id,
            'valide_le' => now(),
        ], $code);

        Journal::ecrire('creation', $marchand, 'Inscription sur place de « '.$marchand->nom_commercial.' »');
        // Lot 2 : les identifiants partent aussi par SMS (parcours 1, INS-10).
        $sms = Sms::envoyer($marchand->user->telephone, MessagesSms::identifiants($marchand->load('user'), $code), 'identifiants', secret: $code);

        return redirect()->route('agent.identifiants', $marchand)->with('code_secret', $code)->with('sms_identifiants', $sms?->statut);
    }

    /** Fiche à remettre au marchand : son numéro et son code secret, montré une seule fois. */
    public function identifiants(Request $request, Marchand $marchand): View|RedirectResponse
    {
        $code = $request->session()->get('code_secret');
        if (! $code) {
            return redirect()->route('agent.marchands.edit', $marchand);
        }

        return view('agent.identifiants', compact('marchand', 'code'));
    }

    public function edit(Marchand $marchand): View
    {
        return view('agent.form', MarchandFormulaire::listes() + [
            'marchand' => $marchand,
            'valeurs' => MarchandFormulaire::valeurs($marchand),
        ]);
    }

    public function update(Request $request, Marchand $marchand): RedirectResponse
    {
        MarchandFormulaire::normaliser($request);
        $donnees = $request->validate(MarchandFormulaire::regles($marchand), MarchandFormulaire::messages());
        MarchandFormulaire::verifierRepere($donnees);

        $avant = $marchand->only(['nom_commercial', 'zone_id', 'latitude', 'longitude', 'installation']);
        $marchand = MarchandFormulaire::enregistrer($donnees, $request, $marchand, ['emplacement_a_valider' => false]);
        $apres = $marchand->only(['nom_commercial', 'zone_id', 'latitude', 'longitude', 'installation']);

        Journal::ecrire('modification', $marchand, 'Correction de la fiche « '.$marchand->nom_commercial.' »', self::serialiser($avant), self::serialiser($apres));

        $retour = $request->user()->estDirection() ? route('direction.marchands.show', $marchand) : route('agent.index');

        return redirect($retour)->with('succes', 'Fiche de « '.$marchand->nom_commercial.' » enregistrée.');
    }

    private static function serialiser(array $valeurs): array
    {
        return array_map(fn ($v) => $v instanceof \BackedEnum ? $v->value : $v, $valeurs);
    }
}
