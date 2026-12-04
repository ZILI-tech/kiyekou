<?php

namespace App\Http\Controllers\Marchand;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Panier;
use App\Support\CodeCommande;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Scan du QR code ou saisie du code au retrait (CMD-10). */
class ScannerController extends Controller
{
    public function index(): View
    {
        return view('marchand.scanner');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:300']], ['code.required' => __('Saisissez le code de la commande.')]);
        $code = CodeCommande::extraire($request->input('code'));
        $commande = $code ? Commande::where('code', $code)->first() : null;

        // QR code d'un panier : on ouvre la commande de ce marchand dans le panier (RG-07, RG-09).
        if (! $commande && $code && ($panier = Panier::where('code', $code)->first())) {
            $commande = $panier->commandes()->where('marchand_id', $request->user()->marchand->id)->first();
            if (! $commande) {
                return back()->withInput()->withErrors(['code' => __('Le panier :code ne contient pas de commande chez vous.', ['code' => $code])]);
            }
        }

        if (! $commande) {
            return back()->withInput()->withErrors(['code' => __('Aucune commande ne porte ce code.')]);
        }
        if ($commande->marchand_id !== $request->user()->marchand->id) {
            return back()->withInput()->withErrors(['code' => __('La commande :code a été passée chez un autre marchand.', ['code' => $code])]);
        }

        return redirect()->route('marchand.commandes.show', ['commande' => $commande->code, 'scan' => 1]);
    }
}
