<?php

namespace App\Http\Controllers;

use App\Models\Marchand;
use App\Models\Marchandise;
use App\Models\Marche;
use App\Models\Panier;
use App\Models\Plat;
use App\Services\Livraisons;
use App\Services\PriseDeCommande;
use App\Support\CodeCommande;
use App\Support\MesTickets;
use App\Support\PanierSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Panier chez plusieurs marchands : une commande par marchand, un seul code et un seul
 * QR code pour le client (CMD-14, RG-07).
 */
class PanierController extends Controller
{
    public function show(Request $request): View
    {
        $groupes = $this->groupes();
        $user = $request->user();
        $contenu = PanierSession::contenu();

        return view('panier.show', [
            'groupes' => $groupes,
            'total' => $groupes->sum('total'),
            'avecLibres' => $groupes->contains(fn ($g) => $g['libres'] !== []),
            'origine' => $contenu['origine'],
            'budget' => $contenu['budget'],
            'plat' => $contenu['plat_id'] ? Plat::find($contenu['plat_id']) : null,
            'quartiers' => Livraisons::quartiers(),
            'client' => [
                'nom' => old('client_nom', $user?->nom_complet ?? ''),
                'telephone' => old('client_telephone', $user?->telephone ?? ''),
            ],
        ]);
    }

    /** Depuis la page de commande d'un marchand : « Mettre dans mon panier ». */
    public function ajouter(Request $request, Marchand $marchand): RedirectResponse
    {
        abort_unless($marchand->estActif(), 404);
        $donnees = $request->validate(PriseDeCommande::reglesLignes(), PriseDeCommande::messages());

        $lignes = PriseDeCommande::lignes($marchand, $donnees['articles'] ?? [], $donnees['libres'] ?? []);
        if ($lignes === []) {
            throw ValidationException::withMessages(['articles' => __('Choisissez au moins un article à mettre dans le panier.')]);
        }

        PanierSession::ajouterArticles(collect($lignes)->whereNotNull('marchandise_id')->mapWithKeys(fn ($l) => [$l['marchandise_id'] => $l['quantite']])->all());
        PanierSession::ajouterLibres($marchand->id, collect($lignes)->whereNull('marchandise_id')
            ->map(fn ($l) => ['designation' => $l['designation'], 'quantite' => $l['quantite'], 'unite' => $l['unite']])->values()->all());

        return redirect()->route('panier')->with('succes', __('Articles de :nom ajoutés au panier. Continuez vos achats ou validez le panier.', ['nom' => $marchand->nom_commercial]));
    }

    /** Quantités, articles retirés, panier vidé. */
    public function modifier(Request $request): RedirectResponse
    {
        if ($request->boolean('vider')) {
            PanierSession::vider();

            return redirect()->route('panier')->with('succes', __('Panier vidé.'));
        }

        $donnees = $request->validate([
            'articles' => ['nullable', 'array'],
            'articles.*' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'retirer' => ['nullable', 'integer'],
            'retirer_libre' => ['nullable', 'regex:/^\d+:\d+$/'],
        ]);

        foreach ($donnees['articles'] ?? [] as $id => $quantite) {
            PanierSession::changerQuantite((int) $id, (float) $quantite);
        }
        if (isset($donnees['retirer'])) {
            PanierSession::changerQuantite((int) $donnees['retirer'], 0);
        }
        if (isset($donnees['retirer_libre'])) {
            [$marchandId, $index] = array_map('intval', explode(':', $donnees['retirer_libre']));
            PanierSession::retirerLibre($marchandId, $index);
        }

        return redirect()->route('panier')->with('succes', __('Panier mis à jour.'));
    }

    /** Validation du panier en un geste : une commande par marchand, un seul QR code (BUD-07). */
    public function commander(Request $request): RedirectResponse
    {
        PriseDeCommande::normaliserClient($request);
        $client = $request->validate(PriseDeCommande::reglesClient() + [
            'articles' => ['nullable', 'array'],
            'articles.*' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'libres_retirees' => ['nullable', 'array'],
            'libres_retirees.*' => ['string', 'regex:/^\d+:\d+$/'],
        ]);

        // Quantités changées et lignes retirées sur la page du panier.
        foreach ($client['articles'] ?? [] as $id => $quantite) {
            PanierSession::changerQuantite((int) $id, (float) $quantite);
        }
        collect($client['libres_retirees'] ?? [])
            ->map(fn (string $cle) => array_map('intval', explode(':', $cle)))
            ->sortByDesc(fn (array $c) => $c[1])
            ->each(fn (array $c) => PanierSession::retirerLibre($c[0], $c[1]));
        unset($client['articles'], $client['libres_retirees']);

        $groupes = $this->groupes();
        if ($groupes->isEmpty()) {
            return redirect()->route('panier')->with('erreur', __('Votre panier est vide.'));
        }
        PriseDeCommande::verifierClient($client['client_telephone']);
        $choixLivraison = Livraisons::valider($request);

        $contenu = PanierSession::contenu();
        $panier = DB::transaction(function () use ($groupes, $client, $contenu, $request, $choixLivraison) {
            $panier = Panier::create($client + [
                'code' => CodeCommande::generer(),
                'marche_id' => Marche::courant()->id,
                'client_id' => $request->user()?->id,
                'total_estime' => $groupes->sum('total'),
                'origine' => $contenu['origine'] === Panier::ASSISTANT ? Panier::ASSISTANT : Panier::PANIER,
                'budget' => $contenu['budget'],
                'plat_id' => $contenu['plat_id'] && Plat::whereKey($contenu['plat_id'])->exists() ? $contenu['plat_id'] : null,
            ]);

            foreach ($groupes as $groupe) {
                $lignes = PriseDeCommande::lignes(
                    $groupe['marchand'],
                    collect($groupe['articles'])->mapWithKeys(fn ($a) => [$a['marchandise']->id => $a['quantite']])->all(),
                    $groupe['libres'],
                );
                PriseDeCommande::creer($groupe['marchand'], $lignes, $client, $request->user()?->id, $panier);
            }
            if ($choixLivraison) {
                Livraisons::creer($panier->commandes()->get(), $choixLivraison, $client);
            }

            return $panier;
        });

        $panier->load('commandes.marchand.user')->commandes->each(fn ($commande) => PriseDeCommande::prevenirMarchand($commande));
        PanierSession::vider();
        MesTickets::ajouter($panier->code);

        return redirect()->route('commande.suivi', $panier->code)->with('nouvelle_commande', true);
    }

    /**
     * Contenu du panier regroupé par marchand, aux prix d'aujourd'hui. Les marchandises
     * qui ne sont plus en vente sortent du panier, avec un message.
     *
     * @return Collection<int, array{marchand: Marchand, articles: list<array{marchandise: Marchandise, quantite: float, montant: int}>, libres: list<array>, total: int}>
     */
    private function groupes(): Collection
    {
        $contenu = PanierSession::contenu();
        $ids = array_keys($contenu['articles']);
        $enVente = Marchandise::enVente()->whereIn('id', $ids)->with(['unite', 'marchand.zone'])->get()->keyBy('id');

        $perdues = array_values(array_diff($ids, $enVente->keys()->all()));
        if ($perdues !== []) {
            PanierSession::oublierArticles($perdues);
            session()->now('erreur', count($perdues) > 1
                ? __(':n articles ne sont plus disponibles : ils ont été retirés du panier.', ['n' => count($perdues)])
                : __('Un article n\'est plus disponible : il a été retiré du panier.'));
        }

        $marchandIds = $enVente->pluck('marchand_id')->merge(array_keys($contenu['libres']))->unique();
        $marchands = Marchand::actifs()->whereIn('id', $marchandIds)->with(['zone', 'user'])->get()->keyBy('id');

        return $marchandIds
            ->filter(fn ($id) => $marchands->has($id))
            ->map(function ($id) use ($marchands, $enVente, $contenu) {
                $articles = $enVente->where('marchand_id', $id)->map(fn (Marchandise $m) => [
                    'marchandise' => $m,
                    'quantite' => (float) $contenu['articles'][$m->id],
                    'montant' => (int) round($m->prix * $contenu['articles'][$m->id]),
                ])->sortBy(fn ($a) => $a['marchandise']->designation)->values()->all();

                return [
                    'marchand' => $marchands[$id],
                    'articles' => $articles,
                    'libres' => $contenu['libres'][$id] ?? [],
                    'total' => array_sum(array_column($articles, 'montant')),
                ];
            })
            ->filter(fn ($g) => $g['articles'] !== [] || $g['libres'] !== [])
            ->sortBy(fn ($g) => $g['marchand']->nom_commercial)
            ->values();
    }
}
