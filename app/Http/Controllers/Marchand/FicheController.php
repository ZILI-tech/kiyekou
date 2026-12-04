<?php

namespace App\Http\Controllers\Marchand;

use App\Enums\Role;
use App\Enums\StatutMarchand;
use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\User;
use App\Notifications\InscriptionAValider;
use App\Services\MarchandFormulaire;
use App\Support\Geo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

/** Le marchand tient sa fiche à jour ; un changement d'emplacement repasse en validation (INS-07). */
class FicheController extends Controller
{
    public function edit(Request $request): View
    {
        $marchand = $request->user()->marchand;

        return view('marchand.fiche', MarchandFormulaire::listes() + [
            'marchand' => $marchand,
            'valeurs' => MarchandFormulaire::valeurs($marchand),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $marchand = $request->user()->marchand;
        MarchandFormulaire::normaliser($request);
        $donnees = $request->validate(MarchandFormulaire::regles($marchand), MarchandFormulaire::messages());
        MarchandFormulaire::verifierRepere($donnees);

        $deplace = (int) $donnees['zone_id'] !== $marchand->zone_id
            || Geo::distance($marchand->latitude, $marchand->longitude, (float) $donnees['latitude'], (float) $donnees['longitude']) > 15;
        $etaitRefuse = $marchand->statut === StatutMarchand::Refuse;

        $attributs = [];
        if ($etaitRefuse) {
            // Une fiche refusée puis corrigée repart en validation.
            $attributs = ['statut' => StatutMarchand::EnAttente, 'motif_statut' => null];
        } elseif ($deplace && $marchand->statut === StatutMarchand::Actif) {
            $attributs = ['emplacement_a_valider' => true];
        }

        $avant = ['zone_id' => $marchand->zone_id, 'latitude' => $marchand->latitude, 'longitude' => $marchand->longitude];
        $marchand = MarchandFormulaire::enregistrer($donnees, $request, $marchand, $attributs);

        $direction = User::where('role', Role::Direction->value)->where('actif', true)->get();
        if ($etaitRefuse) {
            Journal::ecrire('modification', $marchand, 'Fiche corrigée et renvoyée en validation par le marchand');
            Notification::send($direction, new InscriptionAValider($marchand));
        } elseif ($deplace && $marchand->emplacement_a_valider) {
            Journal::ecrire('emplacement', $marchand, 'Changement d\'emplacement déclaré par le marchand', $avant, [
                'zone_id' => $marchand->zone_id, 'latitude' => $marchand->latitude, 'longitude' => $marchand->longitude,
            ]);
            Notification::send($direction, new InscriptionAValider($marchand, 'emplacement'));
        }

        $message = match (true) {
            $etaitRefuse => __('Fiche corrigée et renvoyée à la direction pour validation.'),
            $deplace && $marchand->emplacement_a_valider => __('Fiche enregistrée. Le nouvel emplacement sera vérifié par la direction.'),
            default => __('Fiche enregistrée.'),
        };

        return redirect()->route('marchand.fiche')->with('succes', $message);
    }
}
