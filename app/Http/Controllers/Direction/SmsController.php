<?php

namespace App\Http\Controllers\Direction;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\SmsEnvoi;
use App\Services\Sms;
use App\Support\Telephone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Journal des SMS : ce qui part, à qui, pour quel événement, et le nombre de SMS facturés. */
class SmsController extends Controller
{
    public function index(Request $request): View
    {
        $mois = now()->startOfMonth();
        $requete = SmsEnvoi::query()
            ->when($request->filled('statut'), fn ($q) => $q->where('statut', (string) $request->input('statut')))
            ->when($request->filled('evenement'), fn ($q) => $q->where('evenement', (string) $request->input('evenement')));

        return view('direction.sms', [
            'envois' => (clone $requete)->latest()->paginate(40)->withQueryString(),
            'pilote' => Sms::pilote(),
            'ceMois' => [
                'envoyes' => SmsEnvoi::where('created_at', '>=', $mois)->where('statut', SmsEnvoi::ENVOYE)->sum('segments'),
                'simules' => SmsEnvoi::where('created_at', '>=', $mois)->where('statut', SmsEnvoi::SIMULE)->count(),
                'echecs' => SmsEnvoi::where('created_at', '>=', $mois)->where('statut', SmsEnvoi::ECHEC)->count(),
            ],
            'evenements' => Sms::EVENEMENTS + ['test' => ['SMS de test', 'envoyé depuis cette page']],
        ]);
    }

    /** SMS de test, pour vérifier le réglage du fournisseur. */
    public function test(Request $request): RedirectResponse
    {
        $request->merge(['telephone' => Telephone::normaliser($request->input('telephone'))]);
        $donnees = $request->validate(['telephone' => ['required', 'digits:8']], ['telephone.digits' => 'Saisissez un numéro à 8 chiffres.']);

        $envoi = Sms::envoyer($donnees['telephone'], 'KIYèKOU : SMS de test envoyé par la direction du marché. Si vous le recevez, les SMS fonctionnent.', 'test');
        Journal::ecrire('sms', $envoi, 'SMS de test au '.tel($donnees['telephone']));

        return back()->with($envoi?->statut === SmsEnvoi::ECHEC ? 'erreur' : 'succes', match ($envoi?->statut) {
            SmsEnvoi::ENVOYE => 'SMS de test envoyé au '.tel($donnees['telephone']).'.',
            SmsEnvoi::ECHEC => "Le SMS de test n'est pas parti : voyez la réponse du fournisseur dans le journal.",
            default => 'SMS de test préparé dans le journal : aucun fournisseur SMS n\'est configuré, rien n\'est envoyé.',
        });
    }
}
