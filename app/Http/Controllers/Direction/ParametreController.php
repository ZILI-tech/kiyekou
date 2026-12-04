<?php

namespace App\Http\Controllers\Direction;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Marche;
use App\Services\Sms;
use App\Support\Images;
use App\Support\Telephone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Nom, présentation, horaires, position et délais du marché (DIR-01). */
class ParametreController extends Controller
{
    public function edit(): View
    {
        return view('direction.parametres', ['marche' => Marche::courant(), 'evenements' => Sms::EVENEMENTS, 'pilote' => Sms::pilote()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $marche = Marche::courant();
        $request->merge(['telephone_contact' => Telephone::normaliser($request->input('telephone_contact')) ?: null]);

        $donnees = $request->validate([
            'nom' => ['required', 'string', 'max:120'],
            'ville' => ['nullable', 'string', 'max:80'],
            'presentation' => ['nullable', 'string', 'max:2000'],
            'jours_ouverture' => ['nullable', 'string', 'max:120'],
            'horaires' => ['nullable', 'string', 'max:120'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'zoom' => ['required', 'integer', 'between:12,19'],
            'telephone_contact' => ['nullable', 'digits:8'],
            'email_contact' => ['nullable', 'email', 'max:120'],
            'delai_expiration_heures' => ['required', 'integer', 'between:1,720'],
            'max_commandes_ouvertes' => ['required', 'integer', 'between:1,50'],
            'delai_prix_jours' => ['required', 'integer', 'between:1,90'],
            'alerte_expiration_heures' => ['required', 'integer', 'between:0,72'],
            'sms_evenements' => ['nullable', 'array'],
            'sms_evenements.*' => ['string', Rule::in(array_keys(Sms::EVENEMENTS))],
            'photo' => ['nullable', 'image', 'max:8192'],
        ]);
        unset($donnees['photo']);
        $donnees['sms_evenements'] = array_values($donnees['sms_evenements'] ?? []);

        if ($request->hasFile('photo')) {
            Images::supprimer($marche->photo);
            $donnees['photo'] = Images::stocker($request->file('photo'), 'marche', 1600);
        }

        $suivis = ['nom', 'delai_expiration_heures', 'max_commandes_ouvertes', 'delai_prix_jours', 'alerte_expiration_heures', 'sms_evenements'];
        $avant = $marche->only($suivis);
        $marche->update($donnees);
        Journal::ecrire('parametres', $marche, 'Paramètres du marché mis à jour', $avant, $marche->only($suivis));

        return back()->with('succes', 'Paramètres du marché enregistrés.');
    }
}
