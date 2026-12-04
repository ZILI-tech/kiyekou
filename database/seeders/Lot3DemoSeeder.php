<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\StatutCommande;
use App\Models\Annonce;
use App\Models\AnnonceLecture;
use App\Models\Commande;
use App\Models\Langue;
use App\Models\Livraison;
use App\Models\Marchand;
use App\Models\Marche;
use App\Models\Mouvement;
use App\Models\Paiement;
use App\Models\Panier;
use App\Models\ProduitSuivi;
use App\Models\QuartierLivraison;
use App\Models\RelevePrix;
use App\Models\Reversement;
use App\Models\User;
use App\Models\Vente;
use App\Models\Zone;
use App\Services\Livraisons;
use App\Services\Paiements;
use App\Services\PriseDeCommande;
use App\Services\SuiviPrix;
use Illuminate\Database\Seeder;

/**
 * Données de démonstration du lot 3, à lancer après celles des lots 1 et 2 : poids des bols et sachets
 * pour comparer au kilo, douze semaines de prix relevés, annonces aux marchands, paiements simulés,
 * reversement et remboursement, quartiers, livreurs et livraisons.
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

        // Paiement et livraison ouverts pour la démonstration, en mode simulation.
        Marche::courant()->update(['paiement_en_ligne' => true, 'commission_paiement' => 2, 'livraison_active' => true]);
        $this->livraisonEtLivreurs();
        $this->paiements();
        $this->livraisons();
        $this->langues();
    }

    /**
     * Langues du marché, à traduire par la direction : ajoutées mais pas encore proposées aux visiteurs.
     * Aucune traduction n'est inventée ici ; la direction renomme chaque langue dans sa propre graphie.
     */
    private function langues(): void
    {
        foreach ([['kdh', 'Tem (kotokoli)'], ['kbp', 'Kabiyè'], ['ee', 'Éwé']] as $i => [$code, $nom]) {
            Langue::firstOrCreate(['code' => $code], ['nom' => $nom, 'actif' => false, 'ordre' => $i + 1]);
        }
    }

    /** Quartiers de Sokodé desservis, et deux livreurs (code secret 123456). */
    private function livraisonEtLivreurs(): void
    {
        $marche = Marche::courant();
        foreach ([['Kpangalam', 500], ['Komah', 500], ['Didaouré', 700], ['Kouloundè', 700], ['Tchawanda', 1000]] as $i => [$nom, $frais]) {
            QuartierLivraison::firstOrCreate(['marche_id' => $marche->id, 'nom' => $nom], ['frais' => $frais, 'ordre' => $i + 1, 'actif' => true]);
        }
        foreach ([['ALI', 'Moussa', '97001122'], ['TCHAKOURA', 'Fousseni', '97003344']] as [$nom, $prenoms, $telephone]) {
            User::firstOrCreate(['telephone' => $telephone], ['nom' => $nom, 'prenoms' => $prenoms, 'password' => '123456', 'role' => Role::Livreur, 'actif' => true]);
        }
    }

    /**
     * Paiements simulés : une commande payée qui attend son retrait, deux ventes payées et remises
     * (dont une déjà reversée au marchand), un remboursement à faire, deux paiements sans suite.
     */
    private function paiements(): void
    {
        $direction = User::where('telephone', '90000001')->first();

        $attente = $this->commande('91000001', 'KYK-PAY456', ['Riz parfumé importé' => 2, 'Maïs blanc' => 2], 'Afi KOUMA', '92334455', StatutCommande::Prete, now()->subHours(3));
        $this->payer($attente, 'mixx', '92334455', now()->subHours(3)->addMinutes(2));

        $abla = $this->commande('91000003', 'KYK-ABL901', ['Riz long grain' => 2, 'Huile végétale' => 1, 'Sucre en poudre' => 1], 'Kossi AMEGAN', '92000001', StatutCommande::Prete, now()->subDay());
        $this->payer($abla, 'mixx', '92000001', now()->subDay()->addMinutes(3));
        $this->remettre($abla, now()->subDay()->addHours(2));

        $ama = $this->commande('91000001', 'KYK-AMA902', ['Haricot blanc' => 1, 'Arachide décortiquée' => 1], 'Mawuli ATSU', '96221100', StatutCommande::Prete, now()->subDays(3));
        $this->payer($ama, 'flooz', '96221100', now()->subDays(3)->addMinutes(4));
        $this->remettre($ama, now()->subDays(3)->addHours(1));
        $marchandAma = $this->marchand('91000001');
        $du = $marchandAma->solde();
        if ($du > 0) {
            $reversement = Reversement::create([
                'marchand_id' => $marchandAma->id, 'montant' => $du, 'reseau' => 'mixx', 'telephone' => '91000001',
                'reference' => 'MX'.mt_rand(100000, 999999), 'effectue_par' => $direction?->id, 'effectue_le' => now()->subDays(2),
            ]);
            Mouvement::create([
                'marchand_id' => $marchandAma->id, 'type' => Mouvement::REVERSEMENT, 'montant' => -$du, 'reversement_id' => $reversement->id,
                'libelle' => 'Reversement de la direction (Mixx by Yas)', 'created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2),
            ]);
        }

        // Komlan n'a plus de crevettes : la part du client lui sera rendue.
        $komlan = $this->commande('91000004', 'KYK-KOM903', ['Poisson fumé (chinchard)' => 3, 'Crevettes séchées' => 1], 'Ama GBEDEMAH', '93778899', StatutCommande::EnPreparation, now()->subHours(5));
        $this->payer($komlan, 'mixx', '93778899', now()->subHours(5)->addMinutes(3));
        $komlan->lignes()->where('designation', 'Crevettes séchées')->update(['indisponible' => true]);
        $komlan = $komlan->fresh('lignes');
        $komlan->update(['total_final' => $komlan->totalCalcule()]);
        Paiements::ajuster($komlan);

        // Deux paiements sans suite : refusé sur le téléphone, et jamais validé.
        foreach ([[Paiement::ECHOUE, 'Solde insuffisant (simulation).', 'flooz', '96554433'], [Paiement::EXPIRE, 'Paiement non validé à temps.', 'mixx', '93001122']] as $i => [$statut, $message, $reseau, $telephone]) {
            Paiement::create([
                'reference' => Paiement::nouvelleReference(), 'marche_id' => Marche::courant()->id, 'commande_id' => Commande::where('code', 'KYK-AMA234')->value('id'),
                'montant' => (int) Commande::where('code', 'KYK-AMA234')->value('total_estime'), 'reseau' => $reseau, 'telephone' => $telephone,
                'statut' => $statut, 'pilote' => 'simulation', 'message' => $message, 'confirme_le' => now()->subHours(6 - $i),
                'created_at' => now()->subHours(6 - $i), 'updated_at' => now()->subHours(6 - $i),
            ]);
        }
    }

    /**
     * Livraisons : un panier à prendre à Kpangalam, une commande en route avec Moussa pour le client
     * de démonstration (92 00 00 01), une livraison faite ce matin.
     */
    private function livraisons(): void
    {
        $moussa = User::where('telephone', '97001122')->first();
        $kpangalam = QuartierLivraison::where('nom', 'Kpangalam')->first();
        $komah = QuartierLivraison::where('nom', 'Komah')->first();
        $didaoure = QuartierLivraison::where('nom', 'Didaouré')->first();

        // Panier chez Ama et Abla, livré à Kpangalam, en attente d'un livreur.
        $client = ['client_nom' => 'Essi DOGBE', 'client_telephone' => '93556677', 'client_whatsapp' => null, 'client_quartier' => 'Kpangalam', 'heure_passage' => null, 'note' => null];
        $panier = Panier::create($client + ['code' => 'KYK-LIV777', 'marche_id' => Marche::courant()->id, 'total_estime' => 0, 'origine' => Panier::PANIER]);
        $commandes = collect([
            $this->commande('91000001', 'KYK-LIV771', ['Riz local' => 2], $client['client_nom'], $client['client_telephone'], StatutCommande::Prete, now()->subMinutes(50), $panier),
            $this->commande('91000003', 'KYK-LIV772', ['Huile végétale' => 2, 'Concentré de tomate' => 2], $client['client_nom'], $client['client_telephone'], StatutCommande::EnPreparation, now()->subMinutes(50), $panier),
        ]);
        $panier->update(['total_estime' => $commandes->sum('total_estime')]);
        $this->livraison($commandes, $kpangalam, 'Derrière la pharmacie de Kpangalam, portail bleu', $client, Livraison::A_PRENDRE);

        // Commande payée en ligne chez Fati, récupérée par Moussa, en route vers le client de démonstration.
        $fati = $this->commande('91000002', 'KYK-LIV888', ['Tomate fraîche' => 2, 'Oignon' => 2, 'Gombo' => 1], 'Kossi AMEGAN', '92000001', StatutCommande::Prete, now()->subHours(2));
        $fati->update(['client_id' => User::where('telephone', '92000001')->value('id')]);
        $this->payer($fati, 'mixx', '92000001', now()->subHours(2)->addMinutes(2));
        $livraison = $this->livraison(collect([$fati]), $komah, 'Quartier Komah, maison en face de l\'école primaire', ['client_nom' => 'Kossi AMEGAN', 'client_telephone' => '92000001'], Livraison::ATTRIBUEE, $moussa);
        $this->remettre($fati, now()->subMinutes(30));
        Livraisons::suivre($livraison->fresh());

        // Livraison faite ce matin par Moussa.
        $faite = $this->commande('91000010', 'KYK-LIV999', ['Gari blanc' => 2, 'Huile rouge (palme)' => 1], 'Akossiwa LAWSON', '93445566', StatutCommande::Prete, today()->setTime(8, 10));
        $livraisonFaite = $this->livraison(collect([$faite]), $didaoure, 'Didaouré, boutique de pagnes', ['client_nom' => 'Akossiwa LAWSON', 'client_telephone' => '93445566'], Livraison::ATTRIBUEE, $moussa);
        $this->remettre($faite, today()->setTime(8, 40));
        $livraisonFaite->update(['statut' => Livraison::LIVREE, 'en_route_le' => today()->setTime(8, 45), 'livree_le' => today()->setTime(9, 5)]);

        // Les livreurs n'ont à voir que l'alerte de la livraison encore à prendre.
        $lienAPrendre = route('livreur.show', Livraison::where('statut', Livraison::A_PRENDRE)->first(), false);
        foreach (Livraisons::livreurs() as $livreur) {
            $livreur->unreadNotifications->filter(fn ($n) => ($n->data['lien'] ?? null) !== $lienAPrendre)->markAsRead();
        }
    }

    /** @param  array<string, float>  $articles  désignation => quantité */
    private function commande(string $telephone, string $code, array $articles, string $nom, string $telClient, StatutCommande $statut, $creee, ?Panier $panier = null): Commande
    {
        $marchand = $this->marchand($telephone);
        $ids = [];
        foreach ($articles as $designation => $quantite) {
            $id = $marchand->marchandises()->where('designation', $designation)->orderBy('prix')->value('id');
            if ($id) {
                $ids[$id] = $quantite;
            }
        }
        $client = ['client_nom' => $nom, 'client_telephone' => $telClient, 'client_whatsapp' => null, 'client_quartier' => null, 'heure_passage' => null, 'note' => null];
        $commande = PriseDeCommande::creer($marchand, PriseDeCommande::lignes($marchand, $ids, []), $client, null, $panier);
        $commande->forceFill([
            'code' => $code,
            'statut' => $statut,
            'acceptee_le' => $statut === StatutCommande::Nouvelle ? null : $creee->copy()->addMinutes(5),
            'prete_le' => $statut === StatutCommande::Prete ? $creee->copy()->addMinutes(20) : null,
            'total_final' => $statut === StatutCommande::Prete ? $commande->total_estime : null,
            'limite_retrait' => $creee->copy()->addHours(48),
            'created_at' => $creee,
        ])->save();

        return $commande->fresh(['lignes', 'marchand']);
    }

    private function payer(Commande $commande, string $reseau, string $telephone, $quand): void
    {
        $paiement = Paiement::create([
            'reference' => Paiement::nouvelleReference(), 'marche_id' => Marche::courant()->id, 'commande_id' => $commande->id,
            'montant' => $commande->totalCalcule(), 'reseau' => $reseau, 'telephone' => $telephone, 'statut' => Paiement::EN_ATTENTE,
            'pilote' => 'simulation', 'created_at' => $quand, 'updated_at' => $quand,
        ]);
        $paiement->commandes()->attach($commande->id, ['montant' => $paiement->montant]);
        Paiements::confirmer($paiement, Paiement::REUSSI, 'SIMULATION-'.strtoupper(substr(md5($commande->code), 0, 8)));
        $paiement->refresh()->forceFill(['confirme_le' => $quand])->save();
        $commande->refresh()->forceFill(['payee_le' => $quand])->save();
    }

    /** Remise au client ou au livreur : la vente est enregistrée, et créditée au marchand si elle est payée. */
    private function remettre(Commande $commande, $quand): void
    {
        $commande->refresh()->load('lignes.marchandise');
        $total = $commande->totalCalcule();
        $commande->forceFill(['statut' => StatutCommande::Livree, 'livree_le' => $quand, 'total_final' => $total])->save();
        $vente = Vente::create(['marchand_id' => $commande->marchand_id, 'commande_id' => $commande->id, 'origine' => Vente::COMMANDE, 'montant' => $total, 'vendu_le' => $quand]);
        foreach ($commande->lignes->where('indisponible', false) as $ligne) {
            $vente->lignes()->create(['marchandise_id' => $ligne->marchandise_id, 'designation' => $ligne->designation, 'quantite' => $ligne->quantite, 'montant' => $ligne->montant ?? 0]);
        }
        $mouvement = Paiements::crediter($commande);
        $mouvement?->forceFill(['created_at' => $quand, 'updated_at' => $quand])->save();
    }

    private function livraison($commandes, ?QuartierLivraison $quartier, string $adresse, array $client, string $statut, ?User $livreur = null): Livraison
    {
        $livraison = Livraisons::creer($commandes, ['quartier' => $quartier, 'adresse' => $adresse], $client);
        if ($livreur && $statut !== Livraison::A_PRENDRE) {
            Livraisons::attribuer($livraison, $livreur);
            $livraison->refresh()->update(['attribuee_le' => now()->subMinutes(45)]);
        }

        return $livraison->refresh();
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
