<?php

namespace App\Http\Controllers\Direction;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Marchand;
use App\Models\Mouvement;
use App\Models\Reversement;
use App\Services\MessagesSms;
use App\Services\Sms;
use App\Support\Csv;
use App\Support\Telephone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Reversements aux marchands de leurs ventes payées en ligne (lot 3). */
class ReversementController extends Controller
{
    public function index(): View
    {
        $marchands = Marchand::query()->with('user')->withSum('mouvements', 'montant')->get()
            ->filter(fn (Marchand $m) => (int) $m->mouvements_sum_montant > 0)
            ->sortByDesc('mouvements_sum_montant')->values();

        return view('direction.reversements.index', [
            'marchands' => $marchands,
            'total' => (int) $marchands->sum('mouvements_sum_montant'),
            'reversements' => Reversement::with(['marchand', 'auteur'])->latest('effectue_le')->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['telephone' => Telephone::normaliser($request->input('telephone')) ?: null]);
        $donnees = $request->validate([
            'marchand_id' => ['required', 'integer', Rule::exists('marchands', 'id')],
            'montant' => ['required', 'integer', 'min:1'],
            'reseau' => ['required', Rule::in(array_keys(Reversement::MOYENS))],
            'telephone' => ['nullable', 'required_unless:reseau,especes', 'digits:8'],
            'reference' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:200'],
        ], [
            'telephone.required_unless' => 'Indiquez le numéro qui reçoit l\'argent.',
            'montant.min' => 'Le montant doit être supérieur à zéro.',
        ]);

        $reversement = DB::transaction(function () use ($donnees, $request) {
            $marchand = Marchand::whereKey($donnees['marchand_id'])->lockForUpdate()->first();
            $solde = $marchand->solde();
            if ($donnees['montant'] > $solde) {
                throw ValidationException::withMessages(['montant' => 'La direction ne doit que '.fcfa(max(0, $solde)).' à '.$marchand->nom_commercial.'.']);
            }
            $reversement = Reversement::create($donnees + ['effectue_par' => $request->user()->id, 'effectue_le' => now()]);
            Mouvement::create([
                'marchand_id' => $marchand->id,
                'type' => Mouvement::REVERSEMENT,
                'montant' => -$reversement->montant,
                'reversement_id' => $reversement->id,
                'libelle' => 'Reversement de la direction ('.$reversement->libelleMoyen().')',
            ]);

            return $reversement;
        });

        $reversement->load('marchand.user');
        Sms::envoyer($reversement->marchand->user?->telephone, MessagesSms::reversement($reversement), 'reversement');
        Journal::ecrire('reversement', $reversement->marchand, 'Reversement de '.fcfa($reversement->montant).' à '.$reversement->marchand->nom_commercial.' ('.$reversement->libelleMoyen().')');

        return back()->with('succes', fcfa($reversement->montant).' reversés à '.$reversement->marchand->nom_commercial.'. Le marchand est prévenu.');
    }

    public function export(): StreamedResponse
    {
        return Csv::telecharger('reversements-'.today()->format('Y-m-d').'.csv',
            ['Date', 'Marchand', 'Montant (F)', 'Moyen', 'Numéro', 'Référence', 'Note', 'Par'],
            Reversement::with(['marchand', 'auteur'])->orderBy('effectue_le')->lazy()->map(fn (Reversement $r) => [
                $r->effectue_le->format('d/m/Y H:i'), $r->marchand->nom_commercial, $r->montant, $r->libelleMoyen(),
                $r->telephone ? tel($r->telephone) : '', $r->reference, $r->note, $r->auteur?->nom_complet,
            ]));
    }
}
