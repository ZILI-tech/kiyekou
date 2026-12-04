<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate --seed : listes de la direction + données de démonstration.
     * En production, n'exécutez que ReferentielSeeder puis « php artisan kiyekou:creer-direction ».
     */
    public function run(): void
    {
        $this->call([
            ReferentielSeeder::class,
            CompteDemoSeeder::class,
            MarchandDemoSeeder::class,
            ActiviteDemoSeeder::class,
        ]);
    }
}
