<?php

namespace App\Console\Commands;

use App\Models\Commande;
use Illuminate\Console\Command;

class ExpirerCommandes extends Command
{
    protected $signature = 'kiyekou:expirer-commandes';

    protected $description = 'Passe à « Expirée » les commandes non retirées dans le délai fixé par la direction';

    public function handle(): int
    {
        $nombre = Commande::expirerEnRetard();
        $this->info($nombre === 0 ? 'Aucune commande à expirer.' : "{$nombre} commande(s) expirée(s).");

        return self::SUCCESS;
    }
}
