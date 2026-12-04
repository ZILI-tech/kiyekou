<?php

namespace Database\Seeders;

use App\Enums\Installation;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutMarchand;
use App\Models\Categorie;
use App\Models\Journal;
use App\Models\Marchand;
use App\Models\Marchandise;
use App\Models\Marche;
use App\Models\Secteur;
use App\Models\TypeCommerce;
use App\Models\Unite;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Database\Seeder;

/**
 * Revendeuses et revendeurs fictifs autour du marché d'exemple.
 * Prix fictifs, pour la démonstration.
 */
class MarchandDemoSeeder extends Seeder
{
    public function run(): void
    {
        $marche = Marche::courant();
        $agent = User::where('telephone', '90000002')->first();

        foreach ($this->marchands() as $i => $d) {
            $user = User::updateOrCreate(['telephone' => $d['tel']], [
                'nom' => $d['nom'], 'prenoms' => $d['prenoms'], 'password' => '123456',
                'role' => Role::Marchand, 'actif' => true,
            ]);
            if ($user->marchand) {
                continue;
            }

            $zone = Zone::where('nom', $d['zone'])->first();
            [$dLat, $dLng] = $d['position'];
            $autoInscrit = $d['statut'] === StatutMarchand::EnAttente;

            $marchand = Marchand::create([
                'user_id' => $user->id,
                'marche_id' => $marche->id,
                'zone_id' => $zone?->id,
                'nom_commercial' => $d['enseigne'],
                'sexe' => $d['sexe'],
                'installation' => $d['installation'],
                'allee' => $d['allee'] ?? null,
                'numero_emplacement' => $d['numero'] ?? null,
                'repere' => $d['repere'] ?? null,
                'latitude' => $marche->latitude + $dLat,
                'longitude' => $marche->longitude + $dLng,
                'precision_gps' => 8,
                'whatsapp' => $d['tel'],
                'contact_public' => true,
                'jours_presence' => $d['jours'] ?? ['lun', 'mar', 'mer', 'jeu', 'ven', 'sam'],
                'horaires' => $d['horaires'] ?? '7 h – 18 h',
                'je_vends_aussi' => $d['aussi'] ?? null,
                'nif' => $d['nif'] ?? null,
                'statut' => $d['statut'],
                'emplacement_a_valider' => $d['emplacement_a_valider'] ?? false,
                'inscrit_par' => $autoInscrit ? null : $agent?->id,
                'valide_par' => $autoInscrit ? null : $agent?->id,
                'valide_le' => $autoInscrit ? null : now()->subDays(40 - $i),
            ]);
            $marchand->created_at = now()->subDays(40 - $i);
            $marchand->save();

            $marchand->secteurs()->sync(Secteur::whereIn('nom', $d['secteurs'])->pluck('id'));
            $marchand->types()->sync(TypeCommerce::whereIn('nom', [...$d['ventes'], $d['formalite']])->pluck('id'));
            $marchand->categories()->sync(Categorie::whereIn('nom', $d['categories'])->pluck('id'));
            $marchand->majRecherche();

            foreach ($d['marchandises'] as [$designation, $categorie, $unite, $prix, $quantite, $ppn]) {
                Marchandise::create([
                    'marchand_id' => $marchand->id,
                    'categorie_id' => Categorie::where('nom', $categorie)->value('id'),
                    'unite_id' => Unite::where('nom', $unite)->value('id'),
                    'designation' => $designation,
                    'prix' => $prix,
                    'quantite' => $quantite,
                    'disponible' => true,
                    'visible' => true,
                    'premiere_necessite' => $ppn,
                ]);
            }

            Journal::forceCreate([
                'user_id' => $autoInscrit ? $user->id : $agent?->id,
                'action' => $autoInscrit ? 'inscription' : 'creation',
                'objet_type' => 'Marchand',
                'objet_id' => $marchand->id,
                'description' => ($autoInscrit ? 'Auto-inscription de « ' : 'Inscription sur place de « ').$marchand->nom_commercial.' »',
                'created_at' => $marchand->created_at,
            ]);
        }
    }

    /** @return list<array<string, mixed>> */
    private function marchands(): array
    {
        $actif = StatutMarchand::Actif;

        return [
            [
                'tel' => '91000001', 'nom' => 'KOFFI', 'prenoms' => 'Ama', 'sexe' => Sexe::Femme, 'enseigne' => 'Étal Ama, céréales',
                'installation' => Installation::Etal, 'zone' => 'Zone vivrier', 'allee' => 'A', 'numero' => '12', 'repere' => 'Sous le grand manguier',
                'position' => [0.00055, -0.00062], 'secteurs' => ['Tertiaire'], 'ventes' => ['Détail'], 'formalite' => 'Informel',
                'categories' => ['Céréales', 'Légumineuses'], 'aussi' => 'Sorgho, mil et fonio sur commande', 'statut' => $actif,
                'marchandises' => [
                    ['Riz local', 'Céréales', 'bol', 400, 40, true],
                    ['Riz parfumé importé', 'Céréales', 'kilogramme', 800, 25, true],
                    ['Maïs blanc', 'Céréales', 'bol', 300, 50, true],
                    ['Haricot blanc', 'Légumineuses', 'bol', 500, 30, false],
                    ['Arachide décortiquée', 'Légumineuses', 'bol', 600, 20, false],
                ],
            ],
            [
                'tel' => '91000002', 'nom' => 'ISSAKA', 'prenoms' => 'Fati', 'sexe' => Sexe::Femme, 'enseigne' => 'Chez Fati, légumes frais',
                'installation' => Installation::Etal, 'zone' => 'Zone fruits et légumes', 'allee' => 'B', 'numero' => '4', 'repere' => "Face à l'entrée principale",
                'position' => [0.00061, 0.00048], 'secteurs' => ['Primaire'], 'ventes' => ['Détail'], 'formalite' => 'Informel',
                'categories' => ['Fruits et légumes'], 'aussi' => 'Gboma, adémè et feuilles de saison', 'statut' => $actif,
                'marchandises' => [
                    ['Tomate fraîche', 'Fruits et légumes', 'tas', 200, null, false],
                    ['Oignon', 'Fruits et légumes', 'tas', 100, null, false],
                    ['Piment frais', 'Fruits et légumes', 'tas', 50, null, false],
                    ['Gombo', 'Fruits et légumes', 'tas', 100, null, false],
                    ['Banane plantain', 'Fruits et légumes', 'régime', 2500, null, false],
                ],
            ],
            [
                'tel' => '91000003', 'nom' => 'MENSAH', 'prenoms' => 'Abla', 'sexe' => Sexe::Femme, 'enseigne' => 'Boutique Abla',
                'installation' => Installation::Boutique, 'zone' => 'Zone vivrier', 'allee' => 'C', 'numero' => '1', 'repere' => "Boutique bleue au coin de l'allée C",
                'position' => [0.00042, -0.00031], 'secteurs' => ['Tertiaire'], 'ventes' => ['Détail', 'Demi-gros'], 'formalite' => 'Formel',
                'categories' => ['Alimentaire (épicerie)', 'Hygiène et beauté'], 'nif' => '1000245871', 'statut' => $actif,
                'marchandises' => [
                    ['Riz long grain', 'Alimentaire (épicerie)', 'kilogramme', 650, 50, true],
                    ['Riz long grain, sac de 25 kg', 'Alimentaire (épicerie)', 'sac', 15500, 8, false],
                    ['Huile végétale', 'Alimentaire (épicerie)', 'sachet', 150, 60, true],
                    ['Huile végétale', 'Alimentaire (épicerie)', 'litre', 1300, 24, true],
                    ['Sucre en poudre', 'Alimentaire (épicerie)', 'kilogramme', 700, 30, true],
                    ['Sel fin', 'Alimentaire (épicerie)', 'sachet', 25, 100, true],
                    ['Concentré de tomate', 'Alimentaire (épicerie)', 'sachet', 100, 80, false],
                    ["Cube d'assaisonnement", 'Alimentaire (épicerie)', 'pièce', 25, 200, false],
                    ['Lait en poudre', 'Alimentaire (épicerie)', 'sachet', 100, 40, false],
                    ['Spaghetti', 'Alimentaire (épicerie)', 'sachet', 350, 30, false],
                    ['Savon de ménage', 'Hygiène et beauté', 'pièce', 150, 50, true],
                ],
            ],
            [
                'tel' => '91000004', 'nom' => 'DOSSOU', 'prenoms' => 'Komlan', 'sexe' => Sexe::Homme, 'enseigne' => 'Poissonnerie Komlan',
                'installation' => Installation::Hangar, 'zone' => 'Zone produits animaux', 'numero' => 'H3', 'repere' => 'Hangar des poissons, deuxième table',
                'position' => [-0.00058, 0.00052], 'secteurs' => ['Tertiaire'], 'ventes' => ['Détail', 'Demi-gros'], 'formalite' => 'Semi-formel',
                'categories' => ['Produits animaux'], 'statut' => $actif,
                'marchandises' => [
                    ['Poisson fumé (chinchard)', 'Produits animaux', 'pièce', 100, null, false],
                    ['Poisson frais (capitaine)', 'Produits animaux', 'kilogramme', 2500, null, false],
                    ['Crevettes séchées', 'Produits animaux', 'tas', 500, null, false],
                    ['Hareng saur', 'Produits animaux', 'pièce', 100, null, false],
                ],
            ],
            [
                'tel' => '91000005', 'nom' => 'OURO', 'prenoms' => 'Zalia', 'sexe' => Sexe::Femme, 'enseigne' => 'Volailles Zalia',
                'installation' => Installation::Sol, 'zone' => 'Zone produits animaux', 'repere' => 'Derrière la boucherie',
                'position' => [-0.00071, 0.00066], 'secteurs' => ['Primaire'], 'ventes' => ['Détail'], 'formalite' => 'Informel',
                'categories' => ['Produits animaux'], 'statut' => $actif, 'jours' => ['lun', 'jeu', 'sam'],
                'marchandises' => [
                    ['Poulet bicyclette', 'Produits animaux', 'pièce', 3500, null, false],
                    ['Pintade', 'Produits animaux', 'pièce', 4000, null, false],
                    ['Œufs (plateau de 30)', 'Produits animaux', 'carton', 2300, null, false],
                ],
            ],
            [
                'tel' => '91000006', 'nom' => 'ALASSANI', 'prenoms' => 'Moussa', 'sexe' => Sexe::Homme, 'enseigne' => 'Quincaillerie Alassani',
                'installation' => Installation::Boutique, 'zone' => 'Zone quincaillerie et divers', 'allee' => 'Q', 'numero' => '7', 'repere' => 'À côté du réparateur de motos',
                'position' => [-0.00118, 0.00012], 'secteurs' => ['Tertiaire'], 'ventes' => ['Détail', 'Gros'], 'formalite' => 'Formel',
                'categories' => ['Quincaillerie'], 'nif' => '1000318842', 'statut' => $actif,
                'marchandises' => [
                    ['Ciment 50 kg', 'Quincaillerie', 'sac', 5200, 40, false],
                    ['Clous de 8', 'Quincaillerie', 'kilogramme', 1000, 25, false],
                    ['Fil de fer', 'Quincaillerie', 'kilogramme', 1200, 15, false],
                    ['Pelle', 'Quincaillerie', 'pièce', 3500, 6, false],
                    ['Cadenas', 'Quincaillerie', 'pièce', 1500, 12, false],
                ],
            ],
            [
                'tel' => '91000007', 'nom' => 'KOUMA', 'prenoms' => 'Essi', 'sexe' => Sexe::Femme, 'enseigne' => 'Pagnes Essi',
                'installation' => Installation::Boutique, 'zone' => 'Zone friperie et textile', 'allee' => 'T', 'numero' => '3', 'repere' => 'Boutique jaune, enseigne peinte',
                'position' => [-0.00049, -0.00057], 'secteurs' => ['Tertiaire'], 'ventes' => ['Détail', 'Demi-gros'], 'formalite' => 'Formel',
                'categories' => ['Habillement et textile'], 'statut' => $actif,
                'marchandises' => [
                    ['Pagne wax (6 yards)', 'Habillement et textile', 'pièce', 7500, 20, false],
                    ['Pagne tissé local', 'Habillement et textile', 'pièce', 5000, 8, false],
                    ['Foulard', 'Habillement et textile', 'pièce', 1000, 30, false],
                ],
            ],
            [
                'tel' => '91000008', 'nom' => 'AGBO', 'prenoms' => 'Yawa', 'sexe' => Sexe::Femme, 'enseigne' => 'Friperie Yawa',
                'installation' => Installation::Etal, 'zone' => 'Zone friperie et textile', 'allee' => 'T', 'repere' => 'Sous la bâche verte',
                'position' => [-0.00066, -0.00071], 'secteurs' => ['Tertiaire'], 'ventes' => ['Détail'], 'formalite' => 'Informel',
                'categories' => ['Habillement et textile'], 'statut' => $actif,
                'marchandises' => [
                    ['Chemise friperie', 'Habillement et textile', 'pièce', 1000, null, false],
                    ['Pantalon jean', 'Habillement et textile', 'pièce', 2000, null, false],
                    ['Sandales', 'Habillement et textile', 'paire', 1500, null, false],
                ],
            ],
            [
                'tel' => '91000009', 'nom' => 'AGBEKO', 'prenoms' => 'Komi', 'sexe' => Sexe::Homme, 'enseigne' => 'Kom Électronique',
                'installation' => Installation::Boutique, 'zone' => 'Zone quincaillerie et divers', 'numero' => 'Q12', 'repere' => 'Face à la quincaillerie Alassani',
                'position' => [-0.00109, 0.00031], 'secteurs' => ['Tertiaire'], 'ventes' => ['Détail'], 'formalite' => 'Semi-formel',
                'categories' => ['Téléphonie et électronique'], 'aussi' => "Réparation d'écran et recharge de téléphones", 'statut' => $actif,
                'marchandises' => [
                    ['Chargeur de téléphone', 'Téléphonie et électronique', 'pièce', 1500, 15, false],
                    ['Écouteurs', 'Téléphonie et électronique', 'pièce', 1000, 20, false],
                    ['Torche rechargeable', 'Téléphonie et électronique', 'pièce', 3000, 8, false],
                    ['Piles', 'Téléphonie et électronique', 'pièce', 100, 60, false],
                ],
            ],
            [
                'tel' => '91000010', 'nom' => 'LAWSON', 'prenoms' => 'Afi', 'sexe' => Sexe::Femme, 'enseigne' => 'Afi Transformation',
                'installation' => Installation::Etal, 'zone' => 'Zone vivrier', 'allee' => 'A', 'numero' => '20', 'repere' => 'Près du moulin à maïs',
                'position' => [0.00073, -0.00041], 'secteurs' => ['Secondaire'], 'ventes' => ['Détail', 'Demi-gros'], 'formalite' => 'Informel',
                'categories' => ['Produits transformés'], 'statut' => $actif,
                'marchandises' => [
                    ['Gari blanc', 'Produits transformés', 'bol', 300, null, true],
                    ['Tapioca', 'Produits transformés', 'bol', 400, null, false],
                    ['Beurre de karité', 'Produits transformés', 'boîte', 500, null, false],
                    ['Huile rouge (palme)', 'Produits transformés', 'litre', 1200, null, true],
                    ['Huile rouge (palme)', 'Produits transformés', 'sachet', 200, null, true],
                    ['Farine de manioc', 'Produits transformés', 'bol', 300, null, false],
                ],
            ],
            [
                'tel' => '91000011', 'nom' => 'BOURAÏMA', 'prenoms' => 'Mariam', 'sexe' => Sexe::Femme, 'enseigne' => 'Charbon Mariam',
                'installation' => Installation::Sol, 'zone' => 'Zone quincaillerie et divers', 'repere' => "Bout de l'allée Q, sous l'arbre",
                'position' => [-0.00131, -0.00018], 'secteurs' => ['Tertiaire'], 'ventes' => ['Détail', 'Gros'], 'formalite' => 'Informel',
                'categories' => ['Divers'], 'statut' => $actif,
                'marchandises' => [
                    ['Charbon de bois', 'Divers', 'sac', 3000, null, true],
                    ['Charbon de bois', 'Divers', 'tas', 200, null, true],
                    ['Pétrole lampant', 'Divers', 'litre', 600, null, true],
                ],
            ],
            [
                'tel' => '91000012', 'nom' => 'AFANOU', 'prenoms' => 'Kodjo', 'sexe' => Sexe::Homme, 'enseigne' => 'Kodjo Couture',
                'installation' => Installation::Boutique, 'zone' => 'Zone friperie et textile', 'numero' => 'T9', 'repere' => 'Atelier avec machine à coudre en devanture',
                'position' => [-0.00038, -0.00079], 'secteurs' => ['Tertiaire'], 'ventes' => ['Détail'], 'formalite' => 'Informel',
                'categories' => ['Services'], 'aussi' => 'Boutons, fermetures éclair et fil', 'statut' => $actif,
                'marchandises' => [
                    ["Couture d'une robe", 'Services', 'pièce', 5000, null, false],
                    ['Retouche', 'Services', 'pièce', 500, null, false],
                ],
            ],
            [
                'tel' => '91000013', 'nom' => 'TSOGBE', 'prenoms' => 'Akossiwa', 'sexe' => Sexe::Femme, 'enseigne' => 'Fruits Akossiwa',
                'installation' => Installation::Ambulant, 'zone' => 'Zone fruits et légumes', 'repere' => 'Circule entre les allées B et C',
                'position' => [0.00049, 0.00071], 'secteurs' => ['Primaire'], 'ventes' => ['Détail'], 'formalite' => 'Informel',
                'categories' => ['Fruits et légumes'], 'statut' => StatutMarchand::EnAttente,
                'marchandises' => [
                    ['Orange', 'Fruits et légumes', 'tas', 200, null, false],
                    ['Ananas', 'Fruits et légumes', 'pièce', 500, null, false],
                    ['Papaye', 'Fruits et légumes', 'pièce', 400, null, false],
                ],
            ],
            [
                'tel' => '91000014', 'nom' => 'GBADAGO', 'prenoms' => 'Adjo', 'sexe' => Sexe::Femme, 'enseigne' => 'Ignames Adjo',
                'installation' => Installation::Magasin, 'zone' => 'Zone vivrier', 'allee' => 'D', 'numero' => '2', 'repere' => 'Magasin en tôle, porte rouge',
                'position' => [0.00088, -0.00071], 'secteurs' => ['Tertiaire'], 'ventes' => ['Demi-gros', 'Gros'], 'formalite' => 'Semi-formel',
                'categories' => ['Tubercules'], 'statut' => $actif, 'emplacement_a_valider' => true,
                'marchandises' => [
                    ['Igname', 'Tubercules', 'tas', 1500, 40, true],
                    ['Manioc', 'Tubercules', 'tas', 500, 30, false],
                    ['Patate douce', 'Tubercules', 'tas', 500, 20, false],
                ],
            ],
        ];
    }
}
