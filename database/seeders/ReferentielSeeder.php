<?php

namespace Database\Seeders;

use App\Enums\FamilleType;
use App\Models\Categorie;
use App\Models\Marche;
use App\Models\Secteur;
use App\Models\TypeCommerce;
use App\Models\Unite;
use App\Models\Zone;
use Illuminate\Database\Seeder;

/**
 * Listes de départ proposées dans le cahier des charges (section 3), fiches plats et
 * synonymes, à compléter ou modifier par la direction. Peut être relancé sans risque :
 * les valeurs déjà présentes ne sont ni dupliquées ni modifiées.
 */
class ReferentielSeeder extends Seeder
{
    public function run(): void
    {
        $marche = Marche::query()->first() ?? Marche::create([
            'nom' => 'Marché central (exemple)',
            'ville' => 'Sokodé',
            'presentation' => "Marché d'exemple pour découvrir KIYèKOU. La direction du marché remplace ce texte, le nom, la photo et la position dans les paramètres.",
            'jours_ouverture' => 'Tous les jours, sauf le dimanche',
            'horaires' => 'De 6 h 30 à 18 h 30',
            'latitude' => 8.9850,
            'longitude' => 1.1350,
            'zoom' => 17,
            'telephone_contact' => '90000001',
            'delai_expiration_heures' => 48,
            'max_commandes_ouvertes' => 3,
        ]);

        foreach ([
            ['Zone vivrier', 'Céréales, légumineuses, tubercules et produits transformés'],
            ['Zone fruits et légumes', 'Légumes frais, fruits et feuilles'],
            ['Zone produits animaux', 'Poisson, viande, volaille et œufs'],
            ['Zone friperie et textile', 'Pagnes, friperie, couture'],
            ['Zone quincaillerie et divers', 'Matériaux, électronique, charbon et pétrole'],
        ] as $i => [$nom, $description]) {
            Zone::firstOrCreate(['marche_id' => $marche->id, 'nom' => $nom], ['description' => $description, 'ordre' => $i + 1]);
        }

        foreach ([
            ['Primaire', 'Produits bruts : vivres, élevage, pêche'],
            ['Secondaire', 'Produits transformés et artisanat de production'],
            ['Tertiaire', 'Revente et services'],
        ] as $i => [$nom, $description]) {
            Secteur::firstOrCreate(['nom' => $nom], ['description' => $description, 'ordre' => $i + 1]);
        }

        foreach (['Détail', 'Demi-gros', 'Gros'] as $i => $nom) {
            TypeCommerce::firstOrCreate(['famille' => FamilleType::Vente->value, 'nom' => $nom], ['ordre' => $i + 1]);
        }
        foreach (['Formel', 'Semi-formel', 'Informel'] as $i => $nom) {
            TypeCommerce::firstOrCreate(['famille' => FamilleType::Statut->value, 'nom' => $nom], ['ordre' => $i + 1]);
        }

        $categories = [
            ['Vivrier', '🌾', true, ['Céréales', 'Tubercules', 'Légumineuses']],
            ['Fruits et légumes', '🍅', false, []],
            ['Produits animaux', '🐟', false, []],
            ['Alimentaire (épicerie)', '🛒', true, []],
            ['Produits transformés', '🥫', false, []],
            ['Habillement et textile', '👗', false, []],
            ['Quincaillerie', '🔨', false, []],
            ['Ustensiles et articles ménagers', '🍳', false, []],
            ['Hygiène et beauté', '🧼', false, []],
            ['Téléphonie et électronique', '📱', false, []],
            ['Services', '✂️', false, []],
            ['Divers', '📦', false, []],
        ];
        foreach ($categories as $i => [$nom, $pictogramme, $ppn, $enfants]) {
            $categorie = Categorie::firstOrCreate(['nom' => $nom, 'parent_id' => null], [
                'pictogramme' => $pictogramme,
                'premiere_necessite' => $ppn,
                'ordre' => $i + 1,
            ]);
            foreach ($enfants as $j => $enfant) {
                Categorie::firstOrCreate(['nom' => $enfant, 'parent_id' => $categorie->id], [
                    'premiere_necessite' => $ppn,
                    'ordre' => $j + 1,
                ]);
            }
        }

        foreach ([
            ['kilogramme', 'kg'], ['litre', 'L'], ['pièce', 'pce'], ['tas', 'tas'], ['bol', 'bol'],
            ['boîte', 'boîte'], ['sachet', 'sachet'], ['botte', 'botte'], ['régime', 'régime'], ['sac', 'sac'],
            ['carton', 'carton'], ['mètre', 'm'], ['yard', 'yd'], ['paire', 'paire'],
        ] as $i => [$nom, $abreviation]) {
            Unite::firstOrCreate(['nom' => $nom], ['abreviation' => $abreviation, 'ordre' => $i + 1]);
        }
        // Prix comparables au kilo et au litre (REC-09).
        Unite::where('nom', 'kilogramme')->whereNull('base')->update(['base' => 'kg', 'quantite_base' => 1]);
        Unite::where('nom', 'litre')->whereNull('base')->update(['base' => 'l', 'quantite_base' => 1]);

        // Lot 2 : fiches plats de l'assistant budget et dictionnaire de synonymes.
        $this->call([PlatSeeder::class, SynonymeSeeder::class]);

        // Lot 3 : produits de première nécessité dont la direction suit le prix.
        $this->call(ProduitSuiviSeeder::class);
    }
}
