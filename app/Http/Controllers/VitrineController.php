<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Marchand;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VitrineController extends Controller
{
    public function show(Request $request, Marchand $marchand): View
    {
        $user = $request->user();
        $peutVoir = $marchand->estActif()
            || ($user && ($user->id === $marchand->user_id || in_array($user->role, [Role::Direction, Role::Agent], true)));
        abort_unless($peutVoir, 404);

        $marchand->load(['zone', 'categories', 'types', 'secteurs', 'user']);

        $marchandises = $marchand->marchandises()
            ->where('visible', true)
            ->with(['categorie', 'unite'])
            ->orderByDesc('disponible')
            ->orderBy('designation')
            ->get()
            ->sortBy(fn ($m) => [$m->categorie->ordre, $m->categorie->nom])
            ->groupBy(fn ($m) => $m->categorie->nom);

        return view('public.vitrine', compact('marchand', 'marchandises'));
    }
}
