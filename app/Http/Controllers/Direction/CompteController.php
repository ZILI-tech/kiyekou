<?php

namespace App\Http\Controllers\Direction;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\User;
use App\Services\MarchandFormulaire;
use App\Support\Telephone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Comptes de la direction, des agents recenseurs et des clients (DIR-05). */
class CompteController extends Controller
{
    public function index(Request $request): View
    {
        $role = Role::tryFrom((string) $request->input('role'));
        $comptes = User::query()
            ->when($role, fn ($q) => $q->where('role', $role->value))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('nom', 'like', '%'.$request->input('q').'%')
                ->orWhere('prenoms', 'like', '%'.$request->input('q').'%')
                ->orWhere('telephone', 'like', '%'.preg_replace('/\D/', '', (string) $request->input('q')).'%')))
            ->with('marchand')
            ->orderBy('role')->orderBy('nom')
            ->paginate(30)->withQueryString();

        return view('direction.comptes.index', ['comptes' => $comptes, 'role' => $role]);
    }

    public function create(): View
    {
        return view('direction.comptes.form');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['telephone' => Telephone::normaliser($request->input('telephone'))]);
        $donnees = $request->validate([
            'nom' => ['required', 'string', 'max:60'],
            'prenoms' => ['nullable', 'string', 'max:80'],
            'telephone' => ['required', 'digits:8', 'unique:users,telephone'],
            'role' => ['required', Rule::in([Role::Direction->value, Role::Agent->value, Role::Livreur->value])],
        ], ['telephone.unique' => 'Ce numéro a déjà un compte.']);

        $code = MarchandFormulaire::codeAleatoire();
        $compte = User::create($donnees + ['password' => $code, 'actif' => true]);
        Journal::ecrire('compte', $compte, 'Création du compte '.$compte->role->libelle().' de '.$compte->nom_complet);

        return redirect()->route('direction.comptes.index')->with('identifiants', [
            'nom' => $compte->nom_complet,
            'telephone' => tel($compte->telephone),
            'code' => $code,
        ]);
    }

    public function reinitialiser(Request $request, User $compte): RedirectResponse
    {
        $code = MarchandFormulaire::codeAleatoire();
        $compte->update(['password' => $code]);
        Journal::ecrire('code', $compte, 'Nouveau code secret pour '.$compte->nom_complet);

        return back()->with('identifiants', [
            'nom' => $compte->nom_complet,
            'telephone' => tel($compte->telephone),
            'code' => $code,
        ]);
    }

    public function basculer(Request $request, User $compte): RedirectResponse
    {
        if ($compte->is($request->user())) {
            return back()->with('erreur', 'Vous ne pouvez pas désactiver votre propre compte.');
        }
        $compte->update(['actif' => ! $compte->actif]);
        Journal::ecrire('compte', $compte, 'Compte de '.$compte->nom_complet.' '.($compte->actif ? 'réactivé' : 'désactivé'));

        return back()->with('succes', 'Compte de '.$compte->nom_complet.' '.($compte->actif ? 'réactivé.' : 'désactivé.'));
    }
}
