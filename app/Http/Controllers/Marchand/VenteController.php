<?php

namespace App\Http\Controllers\Marchand;

use App\Http\Controllers\Controller;
use App\Models\Marchandise;
use App\Models\Vente;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Ventes directes : la plupart des ventes se font sur place, sans commande (MAR-03). */
class VenteController extends Controller
{
    public function index(Request $request): View
    {
        $marchand = $request->user()->marchand;
        [$du, $au] = $this->periode($request);
        $requete = Vente::where('marchand_id', $marchand->id)->whereBetween('vendu_le', [$du, $au]);
        $parOrigine = (clone $requete)->selectRaw('origine, count(*) as nombre, sum(montant) as montant')->groupBy('origine')->get()->keyBy('origine');

        return view('marchand.ventes', [
            'marchand' => $marchand,
            'ventes' => (clone $requete)->with(['lignes', 'commande'])->latest('vendu_le')->paginate(30)->withQueryString(),
            'marchandises' => $marchand->marchandises()->with('unite')->orderBy('designation')->get(),
            'du' => $du,
            'au' => $au,
            'totaux' => [
                'montant' => (int) $parOrigine->sum('montant'),
                'nombre' => (int) $parOrigine->sum('nombre'),
                'commandes' => (int) ($parOrigine[Vente::COMMANDE]->montant ?? 0),
                'directes' => (int) ($parOrigine[Vente::DIRECTE]->montant ?? 0),
            ],
        ]);
    }

    /** Historique des ventes de la période en CSV, pour Excel (MAR-08). */
    public function export(Request $request): StreamedResponse
    {
        $marchand = $request->user()->marchand;
        [$du, $au] = $this->periode($request);
        $ventes = Vente::where('marchand_id', $marchand->id)->whereBetween('vendu_le', [$du, $au])
            ->with(['lignes', 'commande'])->orderBy('vendu_le')->get();

        return Csv::telecharger('ventes-'.Str::slug($marchand->nom_commercial).'-'.$du->format('Y-m-d').'-au-'.$au->format('Y-m-d').'.csv', [
            'Date', 'Heure', 'Origine', 'Commande', 'Articles', 'Montant (F CFA)',
        ], $ventes->map(fn (Vente $v) => [
            $v->vendu_le->format('d/m/Y'),
            $v->vendu_le->format('H:i'),
            $v->origine === Vente::COMMANDE ? 'Commande' : 'Sur place',
            $v->commande?->code,
            $v->lignes->map(fn ($l) => qte($l->quantite).' x '.$l->designation)->implode(', '),
            $v->montant,
        ]));
    }

    /**
     * Période choisie : les 7 derniers jours par défaut.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function periode(Request $request): array
    {
        $request->validate(['du' => ['nullable', 'date'], 'au' => ['nullable', 'date']]);
        $du = Carbon::parse($request->input('du', now()->subDays(6)->toDateString()))->startOfDay();
        $au = Carbon::parse($request->input('au', now()->toDateString()))->endOfDay();
        if ($au->lt($du)) {
            [$du, $au] = [$au->copy()->startOfDay(), $du->copy()->endOfDay()];
        }

        return [$du, $au];
    }

    public function store(Request $request): RedirectResponse
    {
        $marchand = $request->user()->marchand;
        $donnees = $request->validate([
            'marchandise_id' => ['nullable', 'integer', Rule::exists('marchandises', 'id')->where('marchand_id', $marchand->id)],
            'quantite' => ['nullable', 'numeric', 'min:0.1', 'max:100000', 'required_with:marchandise_id'],
            'designation' => ['nullable', 'string', 'max:120', 'required_without:marchandise_id'],
            'montant' => ['nullable', 'integer', 'min:1', 'max:100000000', 'required_without:marchandise_id'],
        ], [
            'designation.required_without' => __('Choisissez une marchandise, ou décrivez la vente.'),
            'montant.required_without' => __('Indiquez le montant encaissé.'),
            'quantite.required_with' => __('Indiquez la quantité vendue.'),
        ]);

        $marchandise = isset($donnees['marchandise_id']) ? Marchandise::find($donnees['marchandise_id']) : null;
        $quantite = (float) ($donnees['quantite'] ?? 1);
        $montant = isset($donnees['montant']) ? (int) $donnees['montant'] : (int) round(($marchandise?->prix ?? 0) * $quantite);

        DB::transaction(function () use ($marchand, $marchandise, $quantite, $montant, $donnees) {
            $vente = Vente::create([
                'marchand_id' => $marchand->id,
                'origine' => Vente::DIRECTE,
                'montant' => $montant,
                'vendu_le' => now(),
            ]);
            $vente->lignes()->create([
                'marchandise_id' => $marchandise?->id,
                'designation' => $marchandise?->designation ?? $donnees['designation'],
                'quantite' => $quantite,
                'montant' => $montant,
            ]);
            $marchandise?->retirerDuStock($quantite);
        });

        return back()->with('succes', __('Vente de :montant enregistrée.', ['montant' => fcfa($montant)]));
    }

    public function destroy(Request $request, Vente $vente): RedirectResponse
    {
        abort_unless($vente->marchand_id === $request->user()->marchand->id && $vente->origine === Vente::DIRECTE, 404);
        abort_unless($vente->vendu_le->isToday(), 403, __('Seules les ventes directes du jour peuvent être supprimées.'));
        $vente->delete();

        return back()->with('succes', __('Vente supprimée.'));
    }
}
