<?php

namespace App\Http\Controllers;

use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Models\Marchand;
use App\Models\Panier;
use App\Notifications\CommandeAnnuleeParClient;
use App\Services\Livraisons;
use App\Services\MessagesSms;
use App\Services\Paiements;
use App\Services\PriseDeCommande;
use App\Services\Sms;
use App\Support\CodeCommande;
use App\Support\MesTickets;
use App\Support\PanierSession;
use App\Support\QrCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Côté client : passer une commande, suivre son état ou celui d'un panier, annuler tant que
 * la commande est nouvelle. Un code désigne une commande ou un panier de plusieurs commandes.
 */
class CommandeController extends Controller
{
    public function create(Request $request, Marchand $marchand): View
    {
        abort_unless($marchand->estActif(), 404);
        $marchand->load('zone');

        $articles = $marchand->marchandises()
            ->where('disponible', true)
            ->where('visible', true)
            ->with(['categorie', 'unite'])
            ->orderBy('designation')
            ->get();

        $user = $request->user();

        return view('commande.creer', [
            'marchand' => $marchand,
            'articles' => $articles,
            'preselection' => $request->integer('article') ?: null,
            'libre' => trim((string) $request->input('libre', '')),
            'panier' => PanierSession::nombre(),
            'quartiers' => Livraisons::quartiers(),
            'client' => [
                'nom' => old('client_nom', $user?->nom_complet ?? ''),
                'telephone' => old('client_telephone', $user?->telephone ?? ''),
            ],
        ]);
    }

    public function store(Request $request, Marchand $marchand): RedirectResponse
    {
        abort_unless($marchand->estActif(), 404);
        PriseDeCommande::normaliserClient($request);

        $donnees = $request->validate(PriseDeCommande::reglesLignes() + PriseDeCommande::reglesClient(), PriseDeCommande::messages());

        $lignes = PriseDeCommande::lignes($marchand, $donnees['articles'] ?? [], $donnees['libres'] ?? []);
        if ($lignes === []) {
            throw ValidationException::withMessages([
                'articles' => __('Ajoutez au moins un article : une marchandise de la vitrine ou une ligne de la liste libre.'),
            ]);
        }
        PriseDeCommande::verifierClient($donnees['client_telephone']);
        $choixLivraison = Livraisons::valider($request);

        $commande = DB::transaction(function () use ($marchand, $lignes, $donnees, $request, $choixLivraison) {
            $commande = PriseDeCommande::creer($marchand, $lignes, $donnees, $request->user()?->id);
            if ($choixLivraison) {
                Livraisons::creer(collect([$commande]), $choixLivraison, $donnees);
            }

            return $commande;
        });
        PriseDeCommande::prevenirMarchand($commande);
        MesTickets::ajouter($commande->code);

        return redirect()->route('commande.suivi', $commande->code)->with('nouvelle_commande', true);
    }

    public function show(Request $request, string $code): View|RedirectResponse
    {
        [$commande, $panier] = $this->trouver($code);
        $marchand = $request->user()?->marchand;

        if ($panier) {
            $panier->load(['commandes.lignes', 'commandes.marchand.zone', 'commandes.marchand.user', 'plat', 'commandes.livraison.quartier', 'commandes.livraison.livreur', 'commandes.livraison.commandes.lignes']);
            $panier->commandes->each->expirerSiDepassee();

            // Le marchand qui scanne le QR code du panier arrive sur sa propre commande.
            $sienne = $marchand ? $panier->commandes->firstWhere('marchand_id', $marchand->id) : null;
            if ($sienne) {
                return redirect()->route('marchand.commandes.show', ['commande' => $sienne->code, 'scan' => 1]);
            }

            return view('commande.panier', [
                'panier' => $panier,
                'qr' => QrCode::svg(route('commande.suivi', $panier->code)),
                'etatPaiement' => Paiements::etatPourTicket($panier),
                'voirCode' => $this->voirCode($request, [$panier->code], $panier->client_id),
            ]);
        }

        $commande->expirerSiDepassee();

        // Le marchand qui scanne le QR code avec l'appareil photo arrive sur son écran de retrait.
        if ($marchand && $marchand->id === $commande->marchand_id) {
            return redirect()->route('marchand.commandes.show', ['commande' => $commande->code, 'scan' => 1]);
        }

        $commande->load(['lignes', 'marchand.zone', 'panier', 'paiement', 'livraison.quartier', 'livraison.livreur', 'livraison.commandes.lignes']);

        return view('commande.suivi', [
            'commande' => $commande,
            'qr' => QrCode::svg(route('commande.suivi', $commande->code)),
            'etatPaiement' => Paiements::etatPourTicket($commande),
            'voirCode' => $this->voirCode($request, array_filter([$commande->code, $commande->panier?->code]), $commande->client_id),
        ]);
    }

    public function qr(string $code): Response
    {
        [$commande, $panier] = $this->trouver($code);
        $code = $panier?->code ?? $commande->code;

        return response(QrCode::svg(route('commande.suivi', $code), 480), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /** État interrogé par la page de suivi pour se recharger quand il change. */
    public function statut(string $code): JsonResponse
    {
        [$commande, $panier] = $this->trouver($code);

        if ($panier) {
            $panier->commandes->each->expirerSiDepassee();

            return response()->json([
                'statut' => $panier->commandes()->orderBy('id')->get(['id', 'statut'])->map(fn (Commande $c) => $c->statut->value)->implode(','),
                'libelle' => null,
            ]);
        }

        $commande->expirerSiDepassee();

        return response()->json(['statut' => $commande->statut->value, 'libelle' => $commande->statut->libelle()]);
    }

    public function annuler(string $code): RedirectResponse
    {
        [$commande] = $this->trouver($code);
        abort_if($commande === null, 404);

        if ($commande->statut !== StatutCommande::Nouvelle) {
            return back()->with('erreur', __('Le marchand a déjà commencé à préparer cette commande : appelez-le pour l\'annuler.'));
        }

        $commande->update([
            'statut' => StatutCommande::Annulee,
            'annulee_le' => now(),
            'annulee_par' => 'client',
        ]);
        Paiements::ajuster($commande);
        Livraisons::suivre($commande->livraison);
        $commande->marchand->user->notify(new CommandeAnnuleeParClient($commande));
        Sms::envoyer($commande->marchand->user->telephone, MessagesSms::annuleeParClient($commande), 'commande_annulee');

        return back()->with('succes', __('Commande :code annulée. Le marchand a été prévenu.', ['code' => $commande->code]));
    }

    /** Le code de remise de la livraison : seulement sur le téléphone ou le compte qui a commandé. */
    private function voirCode(Request $request, array $codes, ?int $clientId): bool
    {
        return collect($codes)->contains(fn (string $code) => MesTickets::contient($code))
            || ($clientId !== null && $request->user()?->id === $clientId);
    }

    /** @return array{0: ?Commande, 1: ?Panier} */
    private function trouver(string $code): array
    {
        $code = CodeCommande::extraire($code);
        abort_if($code === null, 404);

        $panier = Panier::where('code', $code)->first();
        if ($panier) {
            return [null, $panier];
        }

        return [Commande::where('code', $code)->firstOrFail(), null];
    }
}
