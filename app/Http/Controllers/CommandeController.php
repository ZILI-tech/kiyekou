<?php

namespace App\Http\Controllers;

use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Models\Marche;
use App\Models\Marchand;
use App\Notifications\CommandeAnnuleeParClient;
use App\Notifications\NouvelleCommande;
use App\Support\CodeCommande;
use App\Support\QrCode;
use App\Support\Telephone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Côté client : passer une commande, suivre son état, l'annuler tant qu'elle est nouvelle.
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
            'client' => [
                'nom' => old('client_nom', $user?->nom_complet ?? ''),
                'telephone' => old('client_telephone', $user?->telephone ?? ''),
            ],
        ]);
    }

    public function store(Request $request, Marchand $marchand): RedirectResponse
    {
        abort_unless($marchand->estActif(), 404);

        $request->merge([
            'client_telephone' => Telephone::normaliser($request->input('client_telephone')),
            'client_whatsapp' => Telephone::normaliser($request->input('client_whatsapp')) ?: null,
        ]);

        $donnees = $request->validate([
            'articles' => ['nullable', 'array'],
            'articles.*' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'libres' => ['nullable', 'array', 'max:30'],
            'libres.*.designation' => ['nullable', 'string', 'max:120'],
            'libres.*.quantite' => ['nullable', 'numeric', 'min:0.1', 'max:9999', 'required_with:libres.*.designation'],
            'libres.*.unite' => ['nullable', 'string', 'max:40'],
            'client_nom' => ['required', 'string', 'max:80'],
            'client_telephone' => ['required', 'digits:8'],
            'client_whatsapp' => ['nullable', 'digits:8'],
            'client_quartier' => ['nullable', 'string', 'max:80'],
            'heure_passage' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'libres.*.quantite.required_with' => 'Indiquez la quantité de chaque article de la liste libre.',
        ]);

        $lignes = $this->lignes($marchand, $donnees);
        if ($lignes === []) {
            throw ValidationException::withMessages([
                'articles' => 'Ajoutez au moins un article : une marchandise de la vitrine ou une ligne de la liste libre.',
            ]);
        }

        // RG-15 : nombre de commandes ouvertes limité par numéro de client.
        $marche = Marche::courant();
        $ouvertes = Commande::ouvertes()->where('client_telephone', $donnees['client_telephone'])->count();
        if ($ouvertes >= $marche->max_commandes_ouvertes) {
            throw ValidationException::withMessages([
                'client_telephone' => "Ce numéro a déjà {$ouvertes} commandes en cours. Retirez-en une ou annulez-la avant d'en passer une autre.",
            ]);
        }

        $commande = DB::transaction(function () use ($marchand, $donnees, $lignes, $marche, $request) {
            $commande = Commande::create([
                'code' => CodeCommande::generer(),
                'marchand_id' => $marchand->id,
                'client_id' => $request->user()?->id,
                'client_nom' => $donnees['client_nom'],
                'client_telephone' => $donnees['client_telephone'],
                'client_whatsapp' => $donnees['client_whatsapp'] ?? null,
                'client_quartier' => $donnees['client_quartier'] ?? null,
                'heure_passage' => $donnees['heure_passage'] ?? null,
                'note' => $donnees['note'] ?? null,
                'statut' => StatutCommande::Nouvelle,
                'total_estime' => array_sum(array_map(fn ($l) => $l['montant'] ?? 0, $lignes)),
                'limite_retrait' => now()->addHours($marche->delai_expiration_heures),
            ]);
            $commande->lignes()->createMany($lignes);

            return $commande;
        });

        $marchand->user->notify(new NouvelleCommande($commande));

        return redirect()->route('commande.suivi', $commande->code)->with('nouvelle_commande', true);
    }

    public function show(Request $request, string $code): View|RedirectResponse
    {
        $commande = $this->trouver($code);
        $commande->expirerSiDepassee();

        // Le marchand qui scanne le QR code avec l'appareil photo arrive sur son écran de retrait.
        $marchand = $request->user()?->marchand;
        if ($marchand && $marchand->id === $commande->marchand_id) {
            return redirect()->route('marchand.commandes.show', ['commande' => $commande->code, 'scan' => 1]);
        }

        $commande->load(['lignes', 'marchand.zone']);

        return view('commande.suivi', [
            'commande' => $commande,
            'qr' => QrCode::svg(route('commande.suivi', $commande->code)),
        ]);
    }

    public function qr(string $code): Response
    {
        $commande = $this->trouver($code);

        return response(QrCode::svg(route('commande.suivi', $commande->code), 480), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function statut(string $code): JsonResponse
    {
        $commande = $this->trouver($code);
        $commande->expirerSiDepassee();

        return response()->json(['statut' => $commande->statut->value, 'libelle' => $commande->statut->libelle()]);
    }

    public function annuler(string $code): RedirectResponse
    {
        $commande = $this->trouver($code);

        if ($commande->statut !== StatutCommande::Nouvelle) {
            return back()->with('erreur', 'Le marchand a déjà commencé à préparer cette commande : appelez-le pour l\'annuler.');
        }

        $commande->update([
            'statut' => StatutCommande::Annulee,
            'annulee_le' => now(),
            'annulee_par' => 'client',
        ]);
        $commande->marchand->user->notify(new CommandeAnnuleeParClient($commande));

        return back()->with('succes', 'Commande annulée. Le marchand a été prévenu.');
    }

    private function trouver(string $code): Commande
    {
        $code = CodeCommande::extraire($code);
        abort_if($code === null, 404);

        return Commande::where('code', $code)->firstOrFail();
    }

    /**
     * Lignes de la commande : marchandises de la vitrine au prix affiché,
     * puis lignes libres sans prix (CMD-01, CMD-02).
     *
     * @return list<array<string, mixed>>
     */
    private function lignes(Marchand $marchand, array $donnees): array
    {
        $catalogue = $marchand->marchandises()
            ->where('disponible', true)
            ->where('visible', true)
            ->with('unite')
            ->get()
            ->keyBy('id');

        $lignes = [];
        foreach ($donnees['articles'] ?? [] as $id => $quantite) {
            $quantite = (float) $quantite;
            $article = $catalogue->get((int) $id);
            if ($quantite <= 0 || ! $article) {
                continue;
            }
            $lignes[] = [
                'marchandise_id' => $article->id,
                'designation' => $article->designation,
                'quantite' => $quantite,
                'unite' => $article->unite->nom,
                'prix_unitaire' => $article->prix,
                'montant' => (int) round($article->prix * $quantite),
            ];
        }

        foreach ($donnees['libres'] ?? [] as $libre) {
            $designation = trim((string) ($libre['designation'] ?? ''));
            if ($designation === '') {
                continue;
            }
            $lignes[] = [
                'marchandise_id' => null,
                'designation' => $designation,
                'quantite' => (float) ($libre['quantite'] ?? 1),
                'unite' => trim((string) ($libre['unite'] ?? '')) ?: null,
                'prix_unitaire' => null,
                'montant' => null,
            ];
        }

        return $lignes;
    }
}
