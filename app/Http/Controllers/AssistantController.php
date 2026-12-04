<?php

namespace App\Http\Controllers;

use App\Models\Marchandise;
use App\Models\Marche;
use App\Models\Panier;
use App\Models\Plat;
use App\Services\AssistantBudget;
use App\Support\PanierSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Assistant budget : « J'ai 1 000 F, je veux préparer du riz » (section 9, BUD-01 à BUD-07). */
class AssistantController extends Controller
{
    public const BUDGET_MIN = 100;

    public const BUDGET_MAX = 1000000;

    public function index(Request $request): View
    {
        $plats = Plat::query()->where('marche_id', Marche::courant()->id)->where('actif', true)
            ->withCount('ingredients')->orderBy('ordre')->orderBy('nom')->get();

        $q = trim((string) $request->input('q', ''));
        $budget = null;
        $personnes = null;
        $plat = null;
        $choix = collect();
        $proposition = null;
        $erreurs = [];

        if ($request->hasAny(['budget', 'plat', 'q'])) {
            $budget = $this->budget($request->input('budget'));
            $plat = $request->filled('plat') ? $plats->firstWhere('slug', (string) $request->input('plat')) : null;

            if ($budget === null) {
                $erreurs['budget'] = __('Indiquez votre budget en francs, entre :min et :max.', ['min' => fcfa(self::BUDGET_MIN), 'max' => fcfa(self::BUDGET_MAX)]);
            }
            if (! $plat && $q === '') {
                $erreurs['plat'] = __('Choisissez un plat, ou tapez ce que vous voulez acheter.');
            }

            if ($erreurs === []) {
                $lat = is_numeric($request->input('lat')) ? (float) $request->input('lat') : null;
                $lng = is_numeric($request->input('lng')) ? (float) $request->input('lng') : null;
                $preference = $request->input('preference') === AssistantBudget::PROCHE ? AssistantBudget::PROCHE : AssistantBudget::PRIX;

                if (! $plat && ! $request->boolean('produit')) {
                    $correspondants = AssistantBudget::platsPour($q);
                    if ($correspondants->count() === 1) {
                        $plat = $correspondants->first();
                    } elseif ($correspondants->count() > 1) {
                        $choix = $correspondants;
                    }
                }

                if ($plat) {
                    $personnes = $request->filled('personnes') ? max(1, min(50, $request->integer('personnes'))) : $plat->personnes;
                    $proposition = AssistantBudget::pourPlat($plat, $budget, $lat, $lng, $preference, $personnes);
                } elseif ($choix->isEmpty()) {
                    $proposition = AssistantBudget::pourProduit($q, $budget, $lat, $lng, $preference);
                }
            }
        }

        return view('assistant.index', [
            'plats' => $plats,
            'budget' => $budget ?? ($request->filled('budget') ? $request->input('budget') : null),
            'q' => $plat ? '' : $q,
            'plat' => $plat,
            'personnes' => $personnes ?? ($request->filled('personnes') ? max(1, min(50, $request->integer('personnes'))) : null),
            'choix' => $choix,
            'proposition' => $proposition,
            'erreurs' => $erreurs,
            'delaiPrix' => Marche::courant()->delai_prix_jours,
        ]);
    }

    /** « Commander ce panier » : les articles retenus passent dans le panier, puis le client le valide. */
    public function commander(Request $request): RedirectResponse
    {
        $donnees = $request->validate([
            'articles' => ['required', 'array'],
            'articles.*' => ['numeric', 'min:0', 'max:9999'],
            'budget' => ['nullable', 'integer', 'min:'.self::BUDGET_MIN, 'max:'.self::BUDGET_MAX],
            'plat_id' => ['nullable', 'integer', Rule::exists('plats', 'id')],
        ], ['articles.required' => __('Votre panier est vide : remettez au moins un article.')]);

        $articles = collect($donnees['articles'])->filter(fn ($q) => (float) $q > 0);
        $enVente = Marchandise::enVente()->whereIn('id', $articles->keys())->pluck('id');
        if ($enVente->isEmpty()) {
            return back()->with('erreur', __('Ces marchandises ne sont plus disponibles : composez un nouveau panier.'));
        }

        PanierSession::ajouterArticles($articles->only($enVente->all())->all());
        PanierSession::origine(Panier::ASSISTANT, $donnees['budget'] ?? null, $donnees['plat_id'] ?? null);

        return redirect()->route('panier')->with('succes', __('Votre panier est prêt. Indiquez votre nom et votre téléphone, puis validez : chaque marchand reçoit sa commande.'));
    }

    private function budget(mixed $saisie): ?int
    {
        $chiffres = preg_replace('/\D/', '', (string) $saisie);
        if ($chiffres === '' || strlen($chiffres) > 9) {
            return null;
        }
        $budget = (int) $chiffres;

        return $budget >= self::BUDGET_MIN && $budget <= self::BUDGET_MAX ? $budget : null;
    }
}
