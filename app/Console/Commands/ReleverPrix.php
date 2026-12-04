<?php

namespace App\Console\Commands;

use App\Services\SuiviPrix;
use Illuminate\Console\Command;

/** Relevé quotidien des prix des produits de première nécessité suivis par la direction (DIR-12). */
class ReleverPrix extends Command
{
    protected $signature = 'kiyekou:relever-prix';

    protected $description = 'Relève les prix du jour des produits de première nécessité suivis';

    public function handle(): int
    {
        $releves = SuiviPrix::relever();
        $this->info($releves.' produit(s) relevé(s).');

        return self::SUCCESS;
    }
}
