<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Support\Telephone;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/** Crée le premier compte de la direction lors d'une installation sans données de démonstration. */
class CreerDirection extends Command
{
    protected $signature = 'kiyekou:creer-direction';

    protected $description = 'Crée un compte « Direction du marché » (numéro de téléphone + code secret)';

    public function handle(): int
    {
        $nom = text('Nom', required: true);
        $prenoms = text('Prénoms');
        $telephone = Telephone::normaliser(text('Téléphone (8 chiffres)', required: true,
            validate: fn (string $v) => strlen(Telephone::normaliser($v)) === 8 ? null : 'Saisissez 8 chiffres.'));

        if (User::where('telephone', $telephone)->exists()) {
            $this->error('Ce numéro a déjà un compte.');

            return self::FAILURE;
        }

        $code = password('Code secret (6 caractères au moins)', required: true,
            validate: fn (string $v) => strlen($v) >= 6 ? null : 'Au moins 6 caractères.');

        User::create([
            'nom' => $nom,
            'prenoms' => $prenoms ?: null,
            'telephone' => $telephone,
            'password' => $code,
            'role' => Role::Direction,
            'actif' => true,
        ]);

        $this->info('Compte de la direction créé. Connexion avec le '.tel($telephone).'.');

        return self::SUCCESS;
    }
}
