<?php

namespace App\Console\Commands;

use App\Models\Annonce;
use Illuminate\Console\Command;

/** Prévient les marchands des annonces programmées qui commencent aujourd'hui (DIR-13). */
class DiffuserAnnonces extends Command
{
    protected $signature = 'kiyekou:diffuser-annonces';

    protected $description = "Prévient les marchands des annonces qui commencent aujourd'hui";

    public function handle(): int
    {
        $annonces = Annonce::enCours()->whereNull('diffusee_le')->get();
        $annonces->each->diffuser();
        $this->info($annonces->count().' annonce(s) diffusée(s).');

        return self::SUCCESS;
    }
}
