<?php

namespace App\Http\Controllers\Marchand;

use App\Http\Controllers\Controller;
use App\Models\Annonce;
use App\Models\AnnonceLecture;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Annonces de la direction dans l'espace du marchand (DIR-13). */
class AnnonceController extends Controller
{
    public function index(Request $request): View
    {
        $marchand = $request->user()->marchand;
        $annonces = Annonce::pour($marchand)->whereDate('debut_le', '<=', today()->toDateString())
            ->with('lectures', fn ($q) => $q->where('user_id', $request->user()->id))
            ->orderByDesc('debut_le')->orderByDesc('id')->limit(30)->get();

        return view('marchand.annonces', compact('annonces'));
    }

    public function lue(Request $request, Annonce $annonce): RedirectResponse
    {
        abort_unless(Annonce::pour($request->user()->marchand)->whereKey($annonce->id)->exists(), 404);
        AnnonceLecture::firstOrCreate(['annonce_id' => $annonce->id, 'user_id' => $request->user()->id], ['lu_le' => now()]);

        return back()->with('succes', __('Annonce marquée comme lue.'));
    }
}
