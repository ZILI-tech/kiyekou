<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Comptes de démonstration. Code secret de tous les comptes : 123456. */
class CompteDemoSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['telephone' => '90000001'], [
            'nom' => 'BAWA', 'prenoms' => 'Rachida', 'password' => '123456', 'role' => Role::Direction, 'actif' => true,
        ]);
        User::updateOrCreate(['telephone' => '90000002'], [
            'nom' => 'ABALO', 'prenoms' => 'Kodjo', 'password' => '123456', 'role' => Role::Agent, 'actif' => true,
        ]);
        User::updateOrCreate(['telephone' => '92000001'], [
            'nom' => 'AMEGAN', 'prenoms' => 'Kossi', 'password' => '123456', 'role' => Role::Client, 'actif' => true,
        ]);
    }
}
