<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompteClientController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $commandes = Commande::query()
            ->where(fn ($q) => $q->where('client_id', $user->id)->orWhere('client_telephone', $user->telephone))
            ->with(['marchand', 'panier'])
            ->withCount('lignes')
            ->latest()
            ->paginate(15);

        return view('client.compte', compact('user', 'commandes'));
    }
}
