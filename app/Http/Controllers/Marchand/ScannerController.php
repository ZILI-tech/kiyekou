<?php

namespace App\Http\Controllers\Marchand;

use App\Http\Controllers\Controller;
use App\Models\Commande;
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
        $request->validate(['code' => ['required', 'string', 'max:300']], ['code.required' => 'Saisissez le code de la commande.']);
        $code = CodeCommande::extraire($request->input('code'));
        $commande = $code ? Commande::where('code', $code)->first() : null;

        if (! $commande) {
            return back()->withInput()->withErrors(['code' => 'Aucune commande ne porte ce code.']);
        }
        if ($commande->marchand_id !== $request->user()->marchand->id) {
            return back()->withInput()->withErrors(['code' => "La commande {$code} a été passée chez un autre marchand."]);
        }

        return redirect()->route('marchand.commandes.show', ['commande' => $commande->code, 'scan' => 1]);
    }
}
