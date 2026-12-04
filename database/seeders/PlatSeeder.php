<?php

namespace Database\Seeders;

use App\Models\Marche;
use App\Models\Plat;
use Illuminate\Database\Seeder;

/**
 * Fiches plats de départ pour l'assistant budget, à adapter par la direction
 * (Direction › Fiches plats). Les mots-clés renvoient aux marchandises du marché.
 * Pour chaque ingrédient : libellé, mot-clé, essentiel, part du budget (%), quantité minimale.
 */
class PlatSeeder extends Seeder
{
    public function run(): void
    {
        $marche = Marche::courant();

        foreach ($this->plats() as $ordre => $fiche) {
            if (Plat::where('marche_id', $marche->id)->where('nom', $fiche['nom'])->exists()) {
                continue;
            }
            $plat = Plat::create([
                'marche_id' => $marche->id,
                'nom' => $fiche['nom'],
                'pictogramme' => $fiche['pictogramme'],
                'description' => $fiche['description'],
                'mots_cles' => $fiche['mots_cles'],
                'actif' => true,
                'ordre' => $ordre + 1,
            ]);
            foreach ($fiche['ingredients'] as $n => [$libelle, $motCle, $essentiel, $part, $minimum]) {
                $plat->ingredients()->create([
                    'libelle' => $libelle,
                    'mot_cle' => $motCle,
                    'essentiel' => $essentiel,
                    'part' => $part,
                    'quantite_min' => $minimum,
                    'ordre' => $n + 1,
                ]);
            }
        }
    }

    /** @return list<array<string, mixed>> */
    private function plats(): array
    {
        return [
            [
                'nom' => 'Riz sauce tomate',
                'pictogramme' => '🍚',
                'description' => 'Riz blanc et sauce tomate à l\'huile, avec ou sans poisson.',
                'mots_cles' => 'riz, riz sauce, riz tomate',
                'ingredients' => [
                    ['Riz', 'riz', true, 40, 1],
                    ['Huile', 'huile', true, 15, 1],
                    ['Concentré de tomate', 'concentré tomate', true, 10, 1],
                    ['Oignons', 'oignon', true, 8, 1],
                    ['Piment', 'piment', true, 5, 1],
                    ['Cubes', 'cube', true, 5, 2],
                    ['Sel', 'sel', true, 2, 1],
                    ['Poisson fumé', 'poisson fumé', false, 15, 1],
                ],
            ],
            [
                'nom' => 'Pâte de maïs, sauce gombo',
                'pictogramme' => '🥣',
                'description' => 'Akoumé et sauce gombo au poisson fumé.',
                'mots_cles' => 'pâte, akoumé, maïs, gombo, sauce gombo',
                'ingredients' => [
                    ['Maïs', 'maïs', true, 35, 1],
                    ['Gombo', 'gombo', true, 15, 1],
                    ['Huile', 'huile', true, 10, 1],
                    ['Piment', 'piment', true, 5, 1],
                    ['Oignons', 'oignon', true, 5, 1],
                    ['Cubes', 'cube', true, 4, 2],
                    ['Sel', 'sel', true, 2, 1],
                    ['Poisson fumé', 'poisson fumé', false, 16, 1],
                    ['Crevettes séchées', 'crevette', false, 8, 1],
                ],
            ],
            [
                'nom' => 'Haricot au gari',
                'pictogramme' => '🫘',
                'description' => 'Haricot cuit, gari, huile rouge et piment.',
                'mots_cles' => 'haricot, niébé, gari, haricot gari',
                'ingredients' => [
                    ['Haricot', 'haricot', true, 45, 1],
                    ['Gari', 'gari', true, 20, 1],
                    ['Huile rouge', 'huile rouge', true, 15, 1],
                    ['Piment', 'piment', true, 10, 1],
                    ['Oignons', 'oignon', true, 5, 1],
                    ['Sel', 'sel', true, 5, 1],
                ],
            ],
            [
                'nom' => "Foufou d'igname, sauce arachide",
                'pictogramme' => '🍠',
                'description' => 'Igname pilée et sauce arachide, avec ou sans poulet.',
                'mots_cles' => 'foufou, igname, sauce arachide, arachide',
                'ingredients' => [
                    ['Igname', 'igname', true, 40, 1],
                    ['Arachide', 'arachide', true, 15, 1],
                    ['Tomate', 'tomate fraîche', true, 10, 1],
                    ['Oignons', 'oignon', true, 5, 1],
                    ['Piment', 'piment', true, 5, 1],
                    ['Cubes', 'cube', true, 3, 2],
                    ['Sel', 'sel', true, 2, 1],
                    ['Poulet', 'poulet', false, 20, 1],
                ],
            ],
            [
                'nom' => 'Spaghetti sauce tomate',
                'pictogramme' => '🍝',
                'description' => 'Spaghetti à la sauce tomate et aux oignons.',
                'mots_cles' => 'spaghetti, pâtes, macaroni',
                'ingredients' => [
                    ['Spaghetti', 'spaghetti', true, 45, 1],
                    ['Huile', 'huile', true, 18, 1],
                    ['Concentré de tomate', 'concentré tomate', true, 14, 1],
                    ['Oignons', 'oignon', true, 10, 1],
                    ['Piment', 'piment', true, 5, 1],
                    ['Cubes', 'cube', true, 5, 2],
                    ['Sel', 'sel', true, 3, 1],
                ],
            ],
        ];
    }
}
