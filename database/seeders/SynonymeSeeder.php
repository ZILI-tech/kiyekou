<?php

namespace Database\Seeders;

use App\Models\Marche;
use App\Models\Synonyme;
use Illuminate\Database\Seeder;

/**
 * Dictionnaire de départ : autres noms et orthographes d'un même produit, que la direction
 * complète avec les noms en langues locales (Direction › Synonymes).
 */
class SynonymeSeeder extends Seeder
{
    public function run(): void
    {
        $marche = Marche::courant();

        foreach ([
            ['cacahuète', 'arachide'],
            ['huile de palme', 'huile rouge'],
            ['bouillon', 'cube'],
            ['tomate concentrée', 'concentré de tomate'],
            ['fufu', 'foufou'],
            ['okra', 'gombo'],
            ['niébé', 'haricot'],
            ['kérosène', 'pétrole'],
            ['pâtes', 'spaghetti'],
            ['savon de Marseille', 'savon de ménage'],
        ] as [$terme, $equivalent]) {
            Synonyme::firstOrCreate(
                ['marche_id' => $marche->id, 'terme' => $terme],
                ['equivalent' => $equivalent, 'actif' => true],
            );
        }
    }
}
