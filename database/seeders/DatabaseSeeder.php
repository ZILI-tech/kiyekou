<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate --seed : listes de la direction, fiches plats, synonymes et données de démonstration.
     * En production, n'exécutez que ReferentielSeeder puis « php artisan kiyekou:creer-direction ».
     */
    public function run(): void
    {
        $this->call([
            ReferentielSeeder::class,
            CompteDemoSeeder::class,
            MarchandDemoSeeder::class,
            ActiviteDemoSeeder::class,
            Lot2DemoSeeder::class,
            Lot3DemoSeeder::class,
        ]);
    }
}
