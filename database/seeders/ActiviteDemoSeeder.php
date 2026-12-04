<?php

namespace Database\Seeders;

use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Models\Marchand;
use App\Models\Marchandise;
use App\Models\User;
use App\Models\Vente;
use App\Notifications\NouvelleCommande;
use App\Support\CodeCommande;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Commandes et ventes de démonstration, pour voir les écrans et les statistiques
 * remplis dès l'installation. Les codes KYK-AMA234, KYK-AMA567 et KYK-ABL789
 * servent au parcours de démonstration décrit dans le README.
 */
class ActiviteDemoSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);
        $client = User::where('telephone', '92000001')->first();
        $ama = $this->marchand('91000001');
        $abla = $this->marchand('91000003');
        if (! $ama || ! $abla || Commande::where('code', 'KYK-AMA234')->exists()) {
            return;
        }

        // Commande nouvelle avec une ligne libre sans prix (parcours 2 du cahier des charges).
        $nouvelle = $this->commande($ama, 'KYK-AMA234', StatutCommande::Nouvelle, $client?->nom_complet ?? 'Kossi AMEGAN', '92000001', [
            ['Riz local', 2],
            ['1 tas de piment', 1, 'libre'],
        ], 'Vers 10 h', now()->subMinutes(25), $client?->id);
        $ama->user->notify(new NouvelleCommande($nouvelle));

        // Commande prête : le marchand la remet après avoir scanné le QR code (parcours 3).
        $this->commande($ama, 'KYK-AMA567', StatutCommande::Prete, 'Essi DOGBE', '93000002', [
            ['Riz parfumé importé', 1],
            ['Haricot blanc', 1],
        ], 'Dans l\'après-midi', now()->subHours(3));

        // Commande en préparation chez Abla, avec une ligne libre à chiffrer.
        $this->commande($abla, 'KYK-ABL789', StatutCommande::EnPreparation, $client?->nom_complet ?? 'Kossi AMEGAN', '92000001', [
            ['Huile végétale', 2, 'sachet'],
            ['Sucre en poudre', 1],
            ['1 paquet de spaghetti', 1, 'libre'],
        ], 'Vers midi', now()->subHour(), $client?->id);

        // Huit semaines de ventes pour remplir les statistiques.
        $vendeurs = Marchand::actifs()->with('marchandises')->whereHas('marchandises')->get();
        foreach ($vendeurs as $marchand) {
            $rythme = mt_rand(2, 6);
            for ($jour = 55; $jour >= 0; $jour--) {
                $date = now()->subDays($jour)->startOfDay();
                if ($date->isSunday()) {
                    continue;
                }
                $nombre = mt_rand(0, $rythme);
                for ($n = 0; $n < $nombre; $n++) {
                    $moment = $date->copy()->addMinutes(mt_rand(390, 1080));
                    if ($moment->isFuture()) {
                        // Aujourd'hui : quelques ventes déjà faites depuis l'ouverture, pour un tableau de bord vivant.
                        if ($jour > 0 || now()->hour < 7) {
                            continue;
                        }
                        $moment = now()->subMinutes(mt_rand(5, max(10, (now()->hour - 6) * 60)));
                    }
                    $article = $marchand->marchandises->random();
                    $quantite = mt_rand(1, 3);
                    $this->vente($marchand, $article, $quantite, $moment, mt_rand(1, 8) === 1);
                }
            }
        }
    }

    private function marchand(string $telephone): ?Marchand
    {
        return User::where('telephone', $telephone)->first()?->marchand;
    }

    /** @param list<array{0: string, 1: float, 2?: string}> $lignes */
    private function commande(Marchand $marchand, string $code, StatutCommande $statut, string $nom, string $telephone, array $lignes, string $heure, Carbon $creee, ?int $clientId = null): Commande
    {
        $commande = Commande::create([
            'code' => $code,
            'marchand_id' => $marchand->id,
            'client_id' => $clientId,
            'client_nom' => $nom,
            'client_telephone' => $telephone,
            'client_whatsapp' => $telephone,
            'client_quartier' => 'Kpangalam',
            'heure_passage' => $heure,
            'statut' => $statut,
            'limite_retrait' => $creee->copy()->addHours(48),
            'acceptee_le' => $statut === StatutCommande::Nouvelle ? null : $creee->copy()->addMinutes(10),
            'prete_le' => $statut === StatutCommande::Prete ? $creee->copy()->addHour() : null,
        ]);
        $commande->created_at = $creee;
        $commande->save();

        foreach ($lignes as $ligne) {
            [$designation, $quantite] = $ligne;
            $type = $ligne[2] ?? null;
            if ($type === 'libre') {
                $commande->lignes()->create(['designation' => $designation, 'quantite' => $quantite]);

                continue;
            }
            $article = $marchand->marchandises()
                ->where('designation', $designation)
                ->when($type, fn ($q) => $q->whereHas('unite', fn ($u) => $u->where('nom', $type)))
                ->with('unite')->first();
            $commande->lignes()->create([
                'marchandise_id' => $article->id,
                'designation' => $article->designation,
                'quantite' => $quantite,
                'unite' => $article->unite->nom,
                'prix_unitaire' => $article->prix,
                'montant' => $article->prix * $quantite,
            ]);
        }

        $commande->load('lignes');
        $commande->update([
            'total_estime' => $commande->totalCalcule(),
            'total_final' => $commande->aDesPrixManquants() ? null : $commande->totalCalcule(),
        ]);

        return $commande;
    }

    /** Vente directe, ou commande livrée suivie de sa vente. */
    private function vente(Marchand $marchand, Marchandise $article, int $quantite, Carbon $moment, bool $parCommande): void
    {
        $montant = $article->prix * $quantite;
        $commandeId = null;

        if ($parCommande) {
            $commande = Commande::create([
                'code' => CodeCommande::generer(),
                'marchand_id' => $marchand->id,
                'client_nom' => collect(['Kossi', 'Afi', 'Yao', 'Abla', 'Fati', 'Komi'])->random().' '.collect(['A.', 'D.', 'K.', 'M.', 'T.'])->random(),
                'client_telephone' => '9'.mt_rand(3000000, 9999999),
                'statut' => StatutCommande::Livree,
                'total_estime' => $montant,
                'total_final' => $montant,
                'limite_retrait' => $moment->copy()->addHours(48),
                'acceptee_le' => $moment->copy()->subMinutes(50),
                'prete_le' => $moment->copy()->subMinutes(20),
                'livree_le' => $moment,
            ]);
            $commande->created_at = $moment->copy()->subHour();
            $commande->updated_at = $moment;
            $commande->save();
            $commande->lignes()->create([
                'marchandise_id' => $article->id,
                'designation' => $article->designation,
                'quantite' => $quantite,
                'unite' => $article->unite?->nom,
                'prix_unitaire' => $article->prix,
                'montant' => $montant,
            ]);
            $commandeId = $commande->id;
        }

        $vente = Vente::create([
            'marchand_id' => $marchand->id,
            'commande_id' => $commandeId,
            'origine' => $parCommande ? Vente::COMMANDE : Vente::DIRECTE,
            'montant' => $montant,
            'vendu_le' => $moment,
        ]);
        $vente->lignes()->create([
            'marchandise_id' => $article->id,
            'designation' => $article->designation,
            'quantite' => $quantite,
            'montant' => $montant,
        ]);
    }
}
