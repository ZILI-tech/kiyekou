<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Panier;
use App\Support\CodeCommande;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SuiviController extends Controller
{
    public function create(): View
    {
        return view('commande.chercher');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:200']], ['code.required' => __('Saisissez le code de votre commande.')]);
        $code = CodeCommande::extraire($request->input('code'));

        if (! $code || (! Commande::where('code', $code)->exists() && ! Panier::where('code', $code)->exists())) {
            return back()->withInput()->withErrors(['code' => __('Aucune commande ne porte ce code. Vérifiez les 6 caractères après « KYK- ».')]);
        }

        return redirect()->route('commande.suivi', $code);
    }
}
