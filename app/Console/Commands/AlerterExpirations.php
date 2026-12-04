<?php

namespace App\Console\Commands;

use App\Models\Commande;
use App\Models\Marche;
use App\Notifications\CommandeExpireBientot;
use App\Services\MessagesSms;
use App\Services\Sms;
use Illuminate\Console\Command;

/**
 * Prévient le marchand et le client avant l'expiration d'une commande non retirée :
 * alerte dans l'espace marchand et SMS (tableau des notifications du cahier des charges).
 */
class AlerterExpirations extends Command
{
    protected $signature = 'kiyekou:alerter-expirations';

    protected $description = "Prévient le marchand et le client des commandes proches de l'expiration";

    public function handle(): int
    {
        $heures = Marche::courant()->alerte_expiration_heures;
        if ($heures <= 0) {
            $this->info('Alertes désactivées dans les paramètres du marché.');

            return self::SUCCESS;
        }

        $commandes = Commande::ouvertes()
            ->whereNull('alerte_expiration_le')
            ->whereBetween('limite_retrait', [now(), now()->addHours($heures)])
            ->with(['marchand.user', 'panier'])
            ->get();

        foreach ($commandes as $commande) {
            $commande->forceFill(['alerte_expiration_le' => now()])->save();
            $commande->marchand->user->notify(new CommandeExpireBientot($commande));
            Sms::envoyer($commande->marchand->user->telephone, MessagesSms::expirationMarchand($commande), 'expiration_proche');
            Sms::envoyer($commande->client_telephone, MessagesSms::expirationClient($commande), 'expiration_proche');
        }

        $this->info($commandes->isEmpty() ? 'Aucune commande à signaler.' : $commandes->count().' commande(s) signalée(s).');

        return self::SUCCESS;
    }
}
