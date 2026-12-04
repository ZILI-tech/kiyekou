<?php

namespace App\Http\Controllers\Direction;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Marchand;
use App\Models\Paiement;
use App\Models\Remboursement;
use App\Services\Paiements;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Paiements Mixx by Yas et Flooz reçus sur le compte du marché (lot 3). */
class PaiementController extends Controller
{
    public function index(Request $request): View
    {
        $statut = in_array($request->input('statut'), [Paiement::REUSSI, Paiement::EN_ATTENTE, Paiement::ECHOUE, Paiement::EXPIRE], true) ? $request->input('statut') : null;
        $debutMois = now()->startOfMonth();
        $reussis = Paiement::where('statut', Paiement::REUSSI)->where('confirme_le', '>=', $debutMois);

        return view('direction.paiements.index', [
            'paiements' => Paiement::with(['commande', 'panier'])
                ->when($statut, fn ($q) => $q->where('statut', $statut))
                ->latest('id')->paginate(30)->withQueryString(),
            'statut' => $statut,
            'chiffres' => [
                'encaisse' => (int) (clone $reussis)->sum('montant'),
                'nombre' => (clone $reussis)->count(),
                'attente_remise' => (int) Commande::ouvertes()->whereNotNull('payee_le')->sum('montant_paye'),
                'a_reverser' => (int) Marchand::query()->withSum('mouvements', 'montant')->get()->sum(fn ($m) => max(0, (int) $m->mouvements_sum_montant)),
                'remboursements' => Remboursement::where('statut', Remboursement::A_FAIRE)->count(),
            ],
            'pilote' => Paiements::pilote(),
            'simulation' => Paiements::simulation(),
            'disponible' => Paiements::disponible(),
        ]);
    }

    public function export(): StreamedResponse
    {
        return Csv::telecharger('paiements-'.today()->format('Y-m-d').'.csv',
            ['Date', 'Référence', 'Commande ou panier', 'Montant (F)', 'Réseau', 'Numéro', 'État', 'Référence opérateur', 'Pilote'],
            Paiement::with(['commande', 'panier'])->orderBy('id')->lazy()->map(fn (Paiement $p) => [
                $p->created_at->format('d/m/Y H:i'), $p->reference, $p->codeObjet(), $p->montant, $p->libelleReseau(),
                tel($p->telephone), $p->libelleStatut(), $p->reference_operateur, $p->pilote,
            ]));
    }
}
