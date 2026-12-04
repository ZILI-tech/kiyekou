<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Langue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Choix de la langue de l'interface (lot 3), gardé sur le téléphone et dans le compte. */
class LangueController extends Controller
{
    public function choisir(Request $request): RedirectResponse
    {
        // La direction peut voir le site dans une langue pas encore activée, pour la relire.
        $codes = $request->user()?->role === Role::Direction ? Langue::pluck('code')->all() : Langue::codesActifs();
        $donnees = $request->validate(['langue' => ['required', 'string', Rule::in([Langue::SOURCE, ...$codes])]]);

        $request->session()->put('langue', $donnees['langue']);
        $request->user()?->forceFill(['langue' => $donnees['langue'] === Langue::SOURCE ? null : $donnees['langue']])->save();

        return back();
    }
}
