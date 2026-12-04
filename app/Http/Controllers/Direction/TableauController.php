<?php

namespace App\Http\Controllers\Direction;

use App\Enums\FamilleType;
use App\Enums\Installation;
use App\Enums\Sexe;
use App\Enums\StatutCommande;
use App\Enums\StatutMarchand;
use App\Http\Controllers\Controller;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\Marchand;
use App\Models\Marchandise;
use App\Models\Marche;
use App\Models\Panier;
use App\Models\Plat;
use App\Models\Secteur;
use App\Models\Signalement;
use App\Models\TypeCommerce;
use App\Models\Vente;
use App\Models\Zone;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Tableau de bord du recensement et de l'activité (DIR-06). */
class TableauController extends Controller
{
    public function index(): View
    {
        Commande::expirerEnRetard();

        $marchands = Marchand::with(['secteurs:id', 'types:id', 'categories:id,parent_id'])->get(['id', 'statut', 'sexe', 'zone_id', 'installation']);
        $actifs = $marchands->where('statut', StatutMarchand::Actif);

        // Vendeurs de produits de première nécessité : au moins une marchandise ou une catégorie concernée.
        $idsPpnMarchandises = Marchandise::premiereNecessite()->distinct()->pluck('marchand_id');
        $idsCategoriesPpn = Categorie::where('premiere_necessite', true)->pluck('id');
        $vendeursPpn = $actifs->filter(fn (Marchand $m) => $idsPpnMarchandises->contains($m->id)
            || $m->categories->pluck('id')->intersect($idsCategoriesPpn)->isNotEmpty()
            || $m->categories->pluck('parent_id')->filter()->intersect($idsCategoriesPpn)->isNotEmpty());

        $debutSemaine = now()->startOfWeek(CarbonInterface::MONDAY);

        return view('direction.tableau', [
            'statuts' => collect(StatutMarchand::cases())->mapWithKeys(fn ($s) => [$s->libelle() => $marchands->where('statut', $s)->count()]),
            'enAttente' => $marchands->where('statut', StatutMarchand::EnAttente)->count(),
            'emplacementsAValider' => Marchand::where('emplacement_a_valider', true)->count(),
            'totalActifs' => $actifs->count(),
            'revendeuses' => $actifs->where('sexe', Sexe::Femme)->count(),
            'revendeurs' => $actifs->where('sexe', Sexe::Homme)->count(),
            'vendeursPpn' => $vendeursPpn->count(),
            'parCategorie' => $this->parCategorie($actifs),
            'parSecteur' => Secteur::actifs()->get()->map(fn ($s) => ['nom' => $s->nom, 'nombre' => $actifs->filter(fn ($m) => $m->secteurs->contains('id', $s->id))->count()]),
            'parVente' => TypeCommerce::actifs()->deFamille(FamilleType::Vente)->get()->map(fn ($t) => ['nom' => $t->nom, 'nombre' => $actifs->filter(fn ($m) => $m->types->contains('id', $t->id))->count()]),
            'parStatutType' => TypeCommerce::actifs()->deFamille(FamilleType::Statut)->get()->map(fn ($t) => ['nom' => $t->nom, 'nombre' => $actifs->filter(fn ($m) => $m->types->contains('id', $t->id))->count()]),
            'parZone' => Zone::actifs()->get()->map(fn ($z) => ['nom' => $z->nom, 'nombre' => $actifs->where('zone_id', $z->id)->count()]),
            'parInstallation' => collect(Installation::cases())->map(fn ($i) => ['nom' => $i->pluriel(), 'nombre' => $actifs->where('installation', $i)->count()]),
            'commandesJour' => Commande::where('created_at', '>=', now()->startOfDay())->count(),
            'commandesSemaine' => Commande::where('created_at', '>=', $debutSemaine)->count(),
            'livreesSemaine' => Commande::where('created_at', '>=', $debutSemaine)->where('statut', StatutCommande::Livree->value)->count(),
            'ventesJour' => (int) Vente::where('vendu_le', '>=', now()->startOfDay())->sum('montant'),
            'ventesSemaine' => (int) Vente::where('vendu_le', '>=', $debutSemaine)->sum('montant'),
            // Lot 2
            'signalements' => Signalement::where('statut', Signalement::OUVERT)->count(),
            'paniersSemaine' => Panier::where('created_at', '>=', $debutSemaine)->count(),
            'paniersAssistant' => Panier::where('created_at', '>=', $debutSemaine)->where('origine', Panier::ASSISTANT)->count(),
            'platsActifs' => Plat::where('actif', true)->count(),
            'prixAConfirmer' => Marchandise::enVente()->where(fn ($q) => $q->whereNull('prix_maj_le')->orWhere('prix_maj_le', '<', Marche::courant()->limitePrixAJour()))->count(),
        ]);
    }

    /** @return Collection<int, array{nom: string, nombre: int}> */
    private function parCategorie(Collection $actifs): Collection
    {
        return Categorie::actifs()->racines()->with('enfants:id,parent_id')->get()->map(function (Categorie $c) use ($actifs) {
            $ids = [$c->id, ...$c->enfants->pluck('id')->all()];

            return [
                'nom' => $c->libelle(),
                'nombre' => $actifs->filter(fn (Marchand $m) => $m->categories->pluck('id')->intersect($ids)->isNotEmpty())->count(),
            ];
        })->sortByDesc('nombre')->values();
    }
}
