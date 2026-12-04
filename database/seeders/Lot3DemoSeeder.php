<?php

namespace Database\Seeders;

use App\Models\Annonce;
use App\Models\AnnonceLecture;
use App\Models\Marchand;
use App\Models\Marche;
use App\Models\ProduitSuivi;
use App\Models\RelevePrix;
use App\Models\User;
use App\Models\Zone;
use App\Services\SuiviPrix;
use Illuminate\Database\Seeder;

/**
 * Données de démonstration du lot 3, à lancer après celles des lots 1 et 2 : poids des bols et sachets
 * pour comparer au kilo, douze semaines de prix relevés, annonces aux marchands.
 */
class Lot3DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Annonce::where('titre', 'Marché fermé le 25 décembre')->exists() || ! $this->marchand('91000001')) {
            return;
        }
        mt_srand(2028);

        $this->contenances();
        $this->historiquePrix();
        $this->annonces();
    }

    /** Ce que pèse un bol ou contient un sachet : les prix se comparent au kilo et au litre (REC-09). */
    private function contenances(): void
    {
        foreach ([
            ['91000001', 'Riz local', 0.75, 'kg'],
            ['91000001', 'Maïs blanc', 1.2, 'kg'],
            ['91000001', 'Haricot blanc', 0.8, 'kg'],
            ['91000001', 'Arachide décortiquée', 0.7, 'kg'],
            ['91000003', 'Huile végétale', 0.1, 'l'],
            ['91000003', 'Sel fin', 0.25, 'kg'],
            ['91000003', 'Lait en poudre', 0.05, 'kg'],
            ['91000010', 'Gari blanc', 0.7, 'kg'],
            ['91000010', 'Tapioca', 0.6, 'kg'],
            ['91000010', 'Farine de manioc', 0.7, 'kg'],
            ['91000010', 'Huile rouge (palme)', 0.15, 'l'],
        ] as [$telephone, $designation, $contenance, $unite]) {
            $this->marchand($telephone)?->marchandises()
                ->where('designation', $designation)
                ->whereHas('unite', fn ($q) => $q->whereNull('base'))
                ->update(['contenance' => $contenance, 'contenance_unite' => $unite]);
        }
    }

    /**
     * Douze semaines de relevés : une marche au hasard qui finit sur les prix d'aujourd'hui,
     * avec la hausse du riz et de l'huile qu'on attend avant les fêtes.
     */
    private function historiquePrix(): void
    {
        SuiviPrix::relever();
        $tendances = ['riz' => 0.07, 'huile vegetale' => 0.05, 'mais' => -0.04, 'gari' => 0.02, 'sucre' => 0.03];

        ProduitSuivi::actifs()->with('unite')->get()->each(function (ProduitSuivi $produit) use ($tendances) {
            $aujourdhui = RelevePrix::where('produit_suivi_id', $produit->id)->whereDate('jour', today()->toDateString())->first();
            if (! $aujourdhui) {
                return;
            }
            $hausse = $tendances[$produit->mot_cle] ?? 0.0;
            $ecartBas = max(0.05, 1 - $aujourdhui->prix_min / max(1, $aujourdhui->prix_moyen));
            $ecartHaut = max(0.05, $aujourdhui->prix_max / max(1, $aujourdhui->prix_moyen) - 1);
            $jours = 12 * 7;

            for ($j = $jours; $j >= 1; $j--) {
                // Un relevé sur deux jours environ, comme un marché qui n'ouvre pas tous les jours.
                if ($j % 7 === 0 || mt_rand(0, 9) < 3) {
                    continue;
                }
                $retard = $j / $jours;
                $moyen = $aujourdhui->prix_moyen * (1 - $hausse * $retard) * (1 + (mt_rand(-30, 30) / 1000));
                RelevePrix::updateOrCreate(
                    ['produit_suivi_id' => $produit->id, 'jour' => today()->subDays($j)->toDateString()],
                    [
                        'prix_moyen' => (int) round($moyen),
                        'prix_min' => (int) round($moyen * (1 - $ecartBas * (0.8 + mt_rand(0, 40) / 100))),
                        'prix_max' => (int) round($moyen * (1 + $ecartHaut * (0.8 + mt_rand(0, 40) / 100))),
                        'offres' => max(1, $aujourdhui->offres - mt_rand(0, 1)),
                    ],
                );
            }
        });
    }

    /** Une fermeture visible aussi des clients, une réunion pour la zone vivrier, une information passée. */
    private function annonces(): void
    {
        $marche = Marche::courant();
        $direction = User::where('telephone', '90000001')->first();
        $vivrier = Zone::where('marche_id', $marche->id)->where('nom', 'like', '%ivrier%')->first();

        $fermeture = Annonce::create([
            'marche_id' => $marche->id, 'type' => 'fermeture', 'titre' => 'Marché fermé le 25 décembre',
            'texte' => "Le marché sera fermé toute la journée du 25 décembre pour Noël.\nRéouverture le 26 décembre à 6 h.",
            'debut_le' => today(), 'fin_le' => today()->setDate(today()->year, 12, 25)->max(today()), 'publique' => true, 'cree_par' => $direction?->id,
        ]);
        $reunion = Annonce::create([
            'marche_id' => $marche->id, 'type' => 'reunion', 'titre' => 'Réunion des revendeuses du vivrier',
            'texte' => 'Samedi à 15 h sous le hangar central : nouvelles places, propreté des allées, paiement par Mixx by Yas et Flooz.',
            'debut_le' => today()->subDay(), 'fin_le' => today()->addDays(3), 'zone_id' => $vivrier?->id, 'cree_par' => $direction?->id,
        ]);
        Annonce::create([
            'marche_id' => $marche->id, 'type' => 'information', 'titre' => 'Coupure d\'eau mardi matin',
            'texte' => 'La société des eaux coupe l\'eau mardi de 7 h à 12 h. Pensez à remplir vos bidons la veille.',
            'debut_le' => today()->subDays(12), 'fin_le' => today()->subDays(9), 'cree_par' => $direction?->id,
        ]);
        foreach ([$fermeture, $reunion] as $annonce) {
            $annonce->diffuser();
        }

        // Quelques marchands ont déjà lu l'annonce de fermeture.
        Marchand::actifs()->with('user')->orderBy('id')->limit(4)->get()
            ->filter(fn (Marchand $m) => $m->user && $m->user->telephone !== '91000001')
            ->each(fn (Marchand $m) => AnnonceLecture::firstOrCreate(['annonce_id' => $fermeture->id, 'user_id' => $m->user->id], ['lu_le' => now()->subHours(mt_rand(1, 8))]));
    }

    private function marchand(string $telephone): ?Marchand
    {
        return Marchand::whereHas('user', fn ($q) => $q->where('telephone', $telephone))->first();
    }
}
