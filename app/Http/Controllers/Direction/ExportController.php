<?php

namespace App\Http\Controllers\Direction;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Vente;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Exports Excel / CSV du recensement, des commandes et des ventes (DIR-08). */
class ExportController extends Controller
{
    public function index(): View
    {
        return view('direction.exports', [
            'du' => now()->startOfMonth()->toDateString(),
            'au' => now()->toDateString(),
        ]);
    }

    public function commandes(Request $request): StreamedResponse
    {
        [$du, $au] = $this->periode($request);
        $commandes = Commande::with('marchand')->withCount('lignes')
            ->whereBetween('created_at', [$du, $au])->orderBy('created_at')->get();

        return Csv::telecharger('commandes-'.$du->format('Y-m-d').'-au-'.$au->format('Y-m-d').'.csv', [
            'Code', 'Date', 'Marchand', 'Statut', 'Articles', 'Total estimé (F CFA)', 'Total final (F CFA)', 'Client', 'Téléphone client',
        ], $commandes->map(fn (Commande $c) => [
            $c->code, $c->created_at->format('d/m/Y H:i'), $c->marchand?->nom_commercial, $c->statut->libelle(),
            $c->lignes_count, $c->total_estime, $c->total_final, $c->client_nom, tel($c->client_telephone),
        ]));
    }

    public function ventes(Request $request): StreamedResponse
    {
        [$du, $au] = $this->periode($request);
        $ventes = Vente::with('marchand')->whereBetween('vendu_le', [$du, $au])->orderBy('vendu_le')->get();

        return Csv::telecharger('ventes-'.$du->format('Y-m-d').'-au-'.$au->format('Y-m-d').'.csv', [
            'Date', 'Marchand', 'Origine', 'Montant (F CFA)',
        ], $ventes->map(fn (Vente $v) => [
            $v->vendu_le->format('d/m/Y H:i'), $v->marchand?->nom_commercial,
            $v->origine === Vente::COMMANDE ? 'Commande' : 'Vente directe', $v->montant,
        ]));
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function periode(Request $request): array
    {
        $request->validate([
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date', 'after_or_equal:du'],
        ]);

        // Sans dates : le mois en cours, comme proposé sur la page des exports.
        return [
            Carbon::parse($request->input('du', now()->startOfMonth()))->startOfDay(),
            Carbon::parse($request->input('au', now()))->endOfDay(),
        ];
    }
}
