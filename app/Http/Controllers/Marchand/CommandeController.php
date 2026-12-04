<?php

namespace App\Http\Controllers\Marchand;

use App\Enums\Role;
use App\Enums\StatutCommande;
use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Livraison;
use App\Models\Signalement;
use App\Models\User;
use App\Models\Vente;
use App\Notifications\SignalementRecu;
use App\Services\Livraisons;
use App\Services\MessagesSms;
use App\Services\Paiements;
use App\Services\Sms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Traitement des commandes par le marchand (CMD-09 à CMD-12). */
class CommandeController extends Controller
{
    private const ONGLETS = [
        'a-traiter' => [StatutCommande::Nouvelle, StatutCommande::EnPreparation],
        'pretes' => [StatutCommande::Prete],
        'terminees' => [StatutCommande::Livree, StatutCommande::Annulee, StatutCommande::Expiree],
    ];

    public function index(Request $request): View
    {
        $marchand = $request->user()->marchand;
        Commande::expirerEnRetard();

        $onglet = array_key_exists($request->input('onglet'), self::ONGLETS) ? $request->input('onglet') : 'a-traiter';
        $statuts = array_map(fn ($s) => $s->value, self::ONGLETS[$onglet]);

        $requete = Commande::where('marchand_id', $marchand->id)->whereIn('statut', $statuts)->withCount('lignes');
        $commandes = $onglet === 'terminees'
            ? $requete->latest('updated_at')->paginate(20)->withQueryString()
            : $requete->oldest()->paginate(50)->withQueryString();

        $compteurs = collect(self::ONGLETS)->map(fn ($s) => Commande::where('marchand_id', $marchand->id)
            ->whereIn('statut', array_map(fn ($x) => $x->value, $s))->count());

        return view('marchand.commandes.index', compact('commandes', 'onglet', 'compteurs'));
    }

    public function show(Request $request, Commande $commande): View
    {
        $this->autoriser($request, $commande);
        $commande->expirerSiDepassee();
        $commande->load(['lignes.marchandise.unite', 'panier', 'paiement', 'remboursements', 'livraison.livreur', 'livraison.quartier']);

        return view('marchand.commandes.show', [
            'commande' => $commande,
            'scan' => $request->boolean('scan'),
            'marchand' => $request->user()->marchand,
        ]);
    }

    public function accepter(Request $request, Commande $commande): RedirectResponse
    {
        $this->autoriser($request, $commande);
        if ($commande->statut !== StatutCommande::Nouvelle) {
            return back()->with('erreur', __('Cette commande n\'est plus nouvelle.'));
        }
        $commande->update(['statut' => StatutCommande::EnPreparation, 'acceptee_le' => now()]);

        return redirect()->route('marchand.commandes.show', ['commande' => $commande->code, 'scan' => $request->boolean('scan') ?: null])
            ->with('succes', __('Commande acceptée : préparez-la puis marquez-la prête.'));
    }

    /** Prix des lignes libres et lignes indisponibles (CMD-09, RG-11). */
    public function enregistrer(Request $request, Commande $commande): RedirectResponse
    {
        $this->autoriser($request, $commande);
        abort_unless($commande->estOuverte(), 409);

        $this->appliquerLignes($request, $commande);

        if ($request->input('suite') === 'prete') {
            return $this->prete($request, $commande);
        }
        if ($request->input('suite') === 'remettre') {
            return $this->remettre($request, $commande);
        }

        return back()->with('succes', __('Prix et disponibilités enregistrés.'));
    }

    public function prete(Request $request, Commande $commande): RedirectResponse
    {
        $this->autoriser($request, $commande);
        $commande->load('lignes');
        if (! in_array($commande->statut, [StatutCommande::Nouvelle, StatutCommande::EnPreparation], true)) {
            return back()->with('erreur', __('Cette commande ne peut plus être marquée prête.'));
        }
        if ($commande->aDesPrixManquants()) {
            return back()->with('erreur', __('Fixez le prix de chaque ligne libre, ou cochez « Indisponible », avant de marquer la commande prête.'));
        }

        $commande->update([
            'statut' => StatutCommande::Prete,
            'acceptee_le' => $commande->acceptee_le ?? now(),
            'prete_le' => now(),
            'total_final' => $commande->totalCalcule(),
        ]);
        Sms::envoyer($commande->client_telephone, MessagesSms::commandePrete($commande->load(['marchand', 'panier'])), 'commande_prete');

        return redirect()->route('marchand.commandes.show', ['commande' => $commande->code, 'scan' => $request->boolean('scan') ?: null])
            ->with('succes', __('Commande prête. Le client la voit sur sa page de suivi.'));
    }

    /** Remise au client : la vente est enregistrée et le stock diminue (RG-14). */
    public function remettre(Request $request, Commande $commande): RedirectResponse
    {
        $this->autoriser($request, $commande);
        $commande->load('lignes.marchandise');
        if (! $commande->estOuverte()) {
            return back()->with('erreur', __('Cette commande est déjà terminée.'));
        }
        if ($commande->aDesPrixManquants()) {
            return back()->with('erreur', __('Fixez le prix de chaque ligne libre avant de remettre la commande.'));
        }
        // Livraison à domicile : la commande se remet au livreur qui a pris la livraison.
        $livraison = $commande->livraison;
        if ($livraison && $livraison->estEnCours() && $livraison->statut === Livraison::A_PRENDRE) {
            return back()->with('erreur', __('Aucun livreur n\'a encore pris cette livraison : gardez la commande, il vous préviendra.'));
        }

        DB::transaction(function () use ($commande) {
            $total = $commande->totalCalcule();
            $commande->update([
                'statut' => StatutCommande::Livree,
                'acceptee_le' => $commande->acceptee_le ?? now(),
                'prete_le' => $commande->prete_le ?? now(),
                'livree_le' => now(),
                'total_final' => $total,
            ]);

            $vente = Vente::create([
                'marchand_id' => $commande->marchand_id,
                'commande_id' => $commande->id,
                'origine' => Vente::COMMANDE,
                'montant' => $total,
                'vendu_le' => now(),
            ]);

            foreach ($commande->lignes->where('indisponible', false) as $ligne) {
                $vente->lignes()->create([
                    'marchandise_id' => $ligne->marchandise_id,
                    'designation' => $ligne->designation,
                    'quantite' => $ligne->quantite,
                    'montant' => $ligne->montant ?? 0,
                ]);
                $ligne->marchandise?->retirerDuStock($ligne->quantite);
            }

            // Payée en ligne : la vente s'inscrit au compte du marchand, que la direction lui reverse.
            Paiements::ajuster($commande);
            Paiements::crediter($commande);
        });

        Livraisons::suivre($commande->livraison);

        return redirect()->route('marchand.commandes.show', $commande->code)
            ->with('succes', $commande->estPayee()
                ? __('Commande remise. Payée en ligne : la direction vous reversera :montant.', ['montant' => fcfa(Paiements::netPaye($commande))])
                : __('Commande remise. La vente est ajoutée à vos chiffres du jour.'));
    }

    public function annuler(Request $request, Commande $commande): RedirectResponse
    {
        $this->autoriser($request, $commande);
        $donnees = $request->validate(['motif' => ['required', 'string', 'max:200']], [
            'motif.required' => __('Indiquez le motif de l\'annulation : le client le verra.'),
        ]);
        if (! $commande->estOuverte()) {
            return back()->with('erreur', __('Cette commande est déjà terminée.'));
        }

        $commande->update([
            'statut' => StatutCommande::Annulee,
            'annulee_le' => now(),
            'annulee_par' => 'marchand',
            'motif_annulation' => $donnees['motif'],
        ]);
        Paiements::ajuster($commande);
        Livraisons::suivre($commande->livraison);
        Sms::envoyer($commande->client_telephone, MessagesSms::annuleeParMarchand($commande->load('marchand')), 'commande_annulee');

        return redirect()->route('marchand.commandes.show', $commande->code)->with('succes', __('Commande annulée.'));
    }

    /** Le marchand signale un client à la direction (DIR-11). */
    public function signaler(Request $request, Commande $commande): RedirectResponse
    {
        $this->autoriser($request, $commande);
        $donnees = $request->validate([
            'motif_signalement' => ['required', Rule::in(array_keys(Signalement::MOTIFS))],
            'details' => ['nullable', 'string', 'max:500'],
        ], ['motif_signalement.required' => __('Choisissez le motif du signalement.')]);

        if (Signalement::where('commande_id', $commande->id)->exists()) {
            return back()->with('erreur', __('Vous avez déjà signalé ce client pour cette commande.'));
        }

        $signalement = Signalement::create([
            'marchand_id' => $commande->marchand_id,
            'commande_id' => $commande->id,
            'telephone' => $commande->client_telephone,
            'motif' => $donnees['motif_signalement'],
            'details' => $donnees['details'] ?? null,
            'statut' => Signalement::OUVERT,
        ]);
        Notification::send(
            User::where('role', Role::Direction->value)->where('actif', true)->get(),
            new SignalementRecu($signalement->load('marchand'))
        );

        return back()->with('succes', __('Signalement envoyé à la direction du marché.'));
    }

    private function autoriser(Request $request, Commande $commande): void
    {
        abort_unless($commande->marchand_id === $request->user()->marchand->id, 404);
    }

    private function appliquerLignes(Request $request, Commande $commande): void
    {
        $donnees = $request->validate([
            'lignes' => ['nullable', 'array'],
            'lignes.*.prix_unitaire' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'lignes.*.indisponible' => ['nullable', 'boolean'],
        ], [
            'lignes.*.prix_unitaire.integer' => __('Saisissez un prix en francs, sans virgule.'),
        ]);

        foreach ($commande->lignes as $ligne) {
            $entree = $donnees['lignes'][$ligne->id] ?? [];
            $ligne->indisponible = (bool) ($entree['indisponible'] ?? false);
            // Commande payée en ligne : les prix sont bloqués ; un article indisponible est remboursé au client.
            if ($ligne->estLibre() && array_key_exists('prix_unitaire', $entree) && ! $commande->estPayee()) {
                $ligne->prix_unitaire = $entree['prix_unitaire'] === null ? null : (int) $entree['prix_unitaire'];
            }
            $ligne->recalculer();
            $ligne->save();
        }

        $commande->load('lignes');
        $commande->update(['total_final' => $commande->aDesPrixManquants() ? null : $commande->totalCalcule()]);
        Paiements::ajuster($commande);
    }
}
