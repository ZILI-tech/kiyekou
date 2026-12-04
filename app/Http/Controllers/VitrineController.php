<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Marchand;
use App\Models\VisiteMarchand;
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

        $this->compterVue($request, $marchand);

        return view('public.vitrine', compact('marchand', 'marchandises'));
    }

    /**
     * Vue de la vitrine (MAR-06) : une par visiteur et par jour, sans compter le marchand
     * lui-même, la direction, les agents ni les robots d'indexation.
     */
    private function compterVue(Request $request, Marchand $marchand): void
    {
        $user = $request->user();
        if (! $marchand->estActif() || ($user && ($user->id === $marchand->user_id || in_array($user->role, [Role::Direction, Role::Agent], true)))) {
            return;
        }
        if (preg_match('/bot|crawl|spider|slurp|preview/i', (string) $request->userAgent())) {
            return;
        }
        $cle = $marchand->id.':'.now()->toDateString();
        $vues = $request->session()->get('vitrines_vues', []);
        if (in_array($cle, $vues, true)) {
            return;
        }
        $request->session()->put('vitrines_vues', array_slice([...$vues, $cle], -50));
        VisiteMarchand::compter([$marchand->id], VisiteMarchand::VUES);
    }
}
