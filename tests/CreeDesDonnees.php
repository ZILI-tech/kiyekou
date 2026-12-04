<?php

namespace Tests;

use App\Enums\FamilleType;
use App\Enums\Installation;
use App\Enums\Role;
use App\Enums\Sexe;
use App\Enums\StatutMarchand;
use App\Models\Categorie;
use App\Models\Marchand;
use App\Models\Marchandise;
use App\Models\Marche;
use App\Models\Secteur;
use App\Models\TypeCommerce;
use App\Models\Unite;
use App\Models\User;
use App\Models\Zone;
use App\Support\Typographie;
use Database\Seeders\ReferentielSeeder;

/** Données minimales pour les tests : listes de la direction, marchands, marchandises. */
trait CreeDesDonnees
{
    /** Texte tel que l'affiche une page : espaces insécables de la typographie française. */
    protected function fr(string $texte): string
    {
        return Typographie::texte($texte);
    }

    protected function listes(): void
    {
        $this->seed(ReferentielSeeder::class);
    }

    protected function compte(Role $role, string $telephone, string $code = '123456'): User
    {
        return User::create([
            'nom' => 'TEST', 'prenoms' => ucfirst($role->value), 'telephone' => $telephone,
            'password' => $code, 'role' => $role, 'actif' => true,
        ]);
    }

    protected function marchand(string $telephone = '91000001', array $attributs = []): Marchand
    {
        $user = $this->compte(Role::Marchand, $telephone);
        $marche = Marche::courant();
        $marchand = Marchand::create($attributs + [
            'user_id' => $user->id,
            'marche_id' => $marche->id,
            'zone_id' => Zone::first()->id,
            'nom_commercial' => 'Étal de test '.$telephone,
            'sexe' => Sexe::Femme,
            'installation' => Installation::Etal,
            'allee' => 'A',
            'latitude' => $marche->latitude,
            'longitude' => $marche->longitude,
            'statut' => StatutMarchand::Actif,
            'jours_presence' => ['lun', 'mar'],
        ]);
        $marchand->secteurs()->sync([Secteur::first()->id]);
        $marchand->types()->sync([
            TypeCommerce::where('famille', FamilleType::Vente->value)->first()->id,
            TypeCommerce::where('famille', FamilleType::Statut->value)->first()->id,
        ]);
        $marchand->categories()->sync([Categorie::where('nom', 'Fruits et légumes')->first()->id]);
        $marchand->majRecherche();

        return $marchand->fresh();
    }

    protected function marchandise(Marchand $marchand, string $designation, int $prix, ?float $quantite = null, string $unite = 'tas', string $categorie = 'Fruits et légumes'): Marchandise
    {
        return Marchandise::create([
            'marchand_id' => $marchand->id,
            'categorie_id' => Categorie::where('nom', $categorie)->first()->id,
            'unite_id' => Unite::where('nom', $unite)->first()->id,
            'designation' => $designation,
            'prix' => $prix,
            'quantite' => $quantite,
            'disponible' => true,
            'visible' => true,
        ]);
    }

    /** Données d'une fiche marchand complète, telle que l'envoie le formulaire. */
    protected function ficheValide(array $surcharges = []): array
    {
        return $surcharges + [
            'nom' => 'ADJO',
            'prenoms' => 'Akouvi',
            'sexe' => 'F',
            'telephone' => '+228 97 11 22 33',
            'nom_commercial' => 'Akouvi légumes',
            'secteurs' => [Secteur::first()->id],
            'types_vente' => [TypeCommerce::where('famille', 'vente')->first()->id],
            'type_statut' => TypeCommerce::where('famille', 'statut')->first()->id,
            'categories' => [Categorie::where('nom', 'Fruits et légumes')->first()->id],
            'installation' => 'etal',
            'je_vends_aussi' => 'Gboma et adémè',
            'jours_presence' => ['lun', 'jeu'],
            'zone_id' => Zone::first()->id,
            'allee' => 'B',
            'latitude' => '8.9851',
            'longitude' => '1.1352',
            'precision_gps' => '9',
            'contact_public' => '1',
        ];
    }
}
