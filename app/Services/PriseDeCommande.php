<?php

namespace App\Services;

use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Models\Marchand;
use App\Models\Marche;
use App\Models\NumeroBloque;
use App\Models\Panier;
use App\Notifications\NouvelleCommande;
use App\Support\CodeCommande;
use App\Support\Telephone;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Règles communes à la commande chez un marchand et au panier chez plusieurs marchands. */
class PriseDeCommande
{
    public static function normaliserClient(Request $request): void
    {
        $request->merge([
            'client_telephone' => Telephone::normaliser($request->input('client_telephone')),
            'client_whatsapp' => Telephone::normaliser($request->input('client_whatsapp')) ?: null,
        ]);
    }

    public static function reglesClient(): array
    {
        return [
            'client_nom' => ['required', 'string', 'max:80'],
            'client_telephone' => ['required', 'digits:8'],
            'client_whatsapp' => ['nullable', 'digits:8'],
            'client_quartier' => ['nullable', 'string', 'max:80'],
            'heure_passage' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public static function reglesLignes(): array
    {
        return [
            'articles' => ['nullable', 'array'],
            'articles.*' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'libres' => ['nullable', 'array', 'max:30'],
            'libres.*.designation' => ['nullable', 'string', 'max:120'],
            'libres.*.quantite' => ['nullable', 'numeric', 'min:0.1', 'max:9999', 'required_with:libres.*.designation'],
            'libres.*.unite' => ['nullable', 'string', 'max:40'],
        ];
    }

    public static function messages(): array
    {
        return ['libres.*.quantite.required_with' => __('Indiquez la quantité de chaque article de la liste libre.')];
    }

    /** Numéro bloqué par la direction (DIR-11) et nombre d'achats en cours (RG-15). */
    public static function verifierClient(string $telephone): void
    {
        $marche = Marche::courant();
        if (NumeroBloque::estBloque($telephone)) {
            throw ValidationException::withMessages([
                'client_telephone' => $marche->telephone_contact
                    ? __('Ce numéro ne peut plus passer de commande sur KIYèKOU. Contactez la direction du marché au :telephone.', ['telephone' => tel($marche->telephone_contact)])
                    : __('Ce numéro ne peut plus passer de commande sur KIYèKOU. Contactez la direction du marché.'),
            ]);
        }

        $achats = self::achatsEnCours($telephone);
        if ($achats >= $marche->max_commandes_ouvertes) {
            throw ValidationException::withMessages([
                'client_telephone' => __('Ce numéro a déjà :n commandes en cours. Retirez-en une ou annulez-la avant d\'en passer une autre.', ['n' => $achats]),
            ]);
        }
    }

    /** Une commande chez un marchand, ou un panier chez plusieurs marchands, compte pour un achat en cours. */
    public static function achatsEnCours(string $telephone): int
    {
        $ouvertes = Commande::ouvertes()->where('client_telephone', $telephone)->get(['id', 'panier_id']);

        return $ouvertes->whereNull('panier_id')->count() + $ouvertes->whereNotNull('panier_id')->pluck('panier_id')->unique()->count();
    }

    /**
     * Lignes d'une commande : marchandises de la vitrine au prix affiché,
     * puis lignes libres sans prix (CMD-01, CMD-02).
     *
     * @return list<array<string, mixed>>
     */
    public static function lignes(Marchand $marchand, array $articles, array $libres): array
    {
        $catalogue = $marchand->marchandises()
            ->where('disponible', true)
            ->where('visible', true)
            ->with('unite')
            ->get()
            ->keyBy('id');

        $lignes = [];
        foreach ($articles as $id => $quantite) {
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

        foreach ($libres as $libre) {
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

    /** @param  array<string, mixed>  $client  coordonnées validées */
    public static function creer(Marchand $marchand, array $lignes, array $client, ?int $clientId, ?Panier $panier = null): Commande
    {
        $commande = Commande::create([
            'code' => CodeCommande::generer(),
            'marchand_id' => $marchand->id,
            'panier_id' => $panier?->id,
            'client_id' => $clientId,
            'client_nom' => $client['client_nom'],
            'client_telephone' => $client['client_telephone'],
            'client_whatsapp' => $client['client_whatsapp'] ?? null,
            'client_quartier' => $client['client_quartier'] ?? null,
            'heure_passage' => $client['heure_passage'] ?? null,
            'note' => $client['note'] ?? null,
            'statut' => StatutCommande::Nouvelle,
            'total_estime' => array_sum(array_map(fn ($l) => $l['montant'] ?? 0, $lignes)),
            'limite_retrait' => now()->addHours(Marche::courant()->delai_expiration_heures),
        ]);
        $commande->lignes()->createMany($lignes);

        return $commande;
    }

    /** Notification dans l'espace marchand (CMD-07) et SMS (lot 2). */
    public static function prevenirMarchand(Commande $commande): void
    {
        $commande->loadMissing('marchand.user');
        $commande->marchand->user->notify(new NouvelleCommande($commande));
        Sms::envoyer($commande->marchand->user->telephone, MessagesSms::nouvelleCommande($commande), 'nouvelle_commande');
    }
}
