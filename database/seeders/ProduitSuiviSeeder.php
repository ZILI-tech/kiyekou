<?php

namespace Database\Seeders;

use App\Models\Marche;
use App\Models\ProduitSuivi;
use App\Models\Unite;
use Illuminate\Database\Seeder;

/** Produits de première nécessité suivis au départ (DIR-12), modifiables par la direction. */
class ProduitSuiviSeeder extends Seeder
{
    public function run(): void
    {
        $marche = Marche::courant();
        $sac = Unite::where('nom', 'sac')->value('id');

        foreach ([
            ['Riz', 'riz', 'kg', null],
            ['Maïs', 'mais', 'kg', null],
            ['Gari', 'gari', 'kg', null],
            ['Haricot', 'haricot', 'kg', null],
            ['Huile végétale', 'huile vegetale', 'l', null],
            ['Huile rouge', 'huile rouge', 'l', null],
            ['Sucre', 'sucre', 'kg', null],
            ['Charbon de bois', 'charbon', null, $sac],
        ] as $i => [$nom, $mot, $base, $unite]) {
            ProduitSuivi::firstOrCreate(
                ['marche_id' => $marche->id, 'mot_cle' => $mot],
                ['nom' => $nom, 'base' => $base, 'unite_id' => $base ? null : $unite, 'ordre' => $i + 1, 'actif' => true],
            );
        }
    }
}
