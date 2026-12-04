<?php

namespace App\Console\Commands;

use App\Models\Paiement;
use App\Services\Paiements;
use Illuminate\Console\Command;

/** Demande à l'agrégateur l'état des paiements en attente, et abandonne ceux qui ont dépassé le délai. */
class VerifierPaiements extends Command
{
    protected $signature = 'kiyekou:verifier-paiements';

    protected $description = 'Met à jour les paiements Mixx by Yas et Flooz en attente';

    public function handle(): int
    {
        $paiements = Paiement::where('statut', Paiement::EN_ATTENTE)->get();
        $paiements->each(fn (Paiement $p) => Paiements::actualiser($p));
        $this->info($paiements->count().' paiement(s) vérifié(s).');

        return self::SUCCESS;
    }
}
