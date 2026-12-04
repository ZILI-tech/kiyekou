<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Models\Livraison;
use App\Models\Marche;
use App\Models\QuartierLivraison;
use App\Models\User;
use App\Notifications\LivraisonAPrendre;
use App\Notifications\LivraisonAttribuee;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Livraison à domicile (lot 3) : le client choisit son quartier, un livreur du marché prend la
 * livraison, récupère chaque commande chez son marchand, puis la remet au client contre son code.
 */
class Livraisons
{
    /** Quartiers proposés aux clients ; vide si la direction n'a pas ouvert la livraison. */
    public static function quartiers(): Collection
    {
        $marche = Marche::courant();
        if (! $marche->livraison_active) {
            return collect();
        }

        return QuartierLivraison::where('marche_id', $marche->id)->actifs()->get();
    }

    /**
     * Choix du client dans le formulaire de commande : null pour un retrait au marché.
     *
     * @return array{quartier: QuartierLivraison, adresse: string}|null
     */
    public static function valider(Request $request): ?array
    {
        if ($request->input('mode_retrait') !== 'livraison') {
            return null;
        }
        if (self::quartiers()->isEmpty()) {
            throw ValidationException::withMessages(['mode_retrait' => __('La livraison à domicile n\'est pas proposée en ce moment : choisissez le retrait au marché.')]);
        }
        $donnees = $request->validate([
            'quartier_livraison_id' => ['required', 'integer', Rule::exists('quartiers_livraison', 'id')->where('actif', true)->where('marche_id', Marche::courant()->id)],
            'adresse_livraison' => ['required', 'string', 'max:200'],
        ], [
            'quartier_livraison_id.required' => __('Choisissez votre quartier pour la livraison.'),
            'adresse_livraison.required' => __('Indiquez où vous livrer : rue, maison, repère.'),
        ]);

        return ['quartier' => QuartierLivraison::find($donnees['quartier_livraison_id']), 'adresse' => trim($donnees['adresse_livraison'])];
    }

    /** @param  Collection<int, Commande>  $commandes  la commande, ou les commandes du panier */
    public static function creer(Collection $commandes, array $choix, array $client): Livraison
    {
        $livraison = Livraison::create([
            'marche_id' => Marche::courant()->id,
            'quartier_id' => $choix['quartier']->id,
            'adresse' => $choix['adresse'],
            'client_nom' => $client['client_nom'],
            'client_telephone' => $client['client_telephone'],
            'frais' => $choix['quartier']->frais,
            'code_remise' => str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT),
            'statut' => Livraison::A_PRENDRE,
        ]);
        Commande::whereIn('id', $commandes->pluck('id'))->update(['livraison_id' => $livraison->id]);
        Notification::send(self::livreurs(), new LivraisonAPrendre($livraison->load('quartier')));

        return $livraison;
    }

    public static function livreurs(): Collection
    {
        return User::where('role', Role::Livreur->value)->where('actif', true)->orderBy('nom')->get();
    }

    /** Le premier livreur qui la prend l'a : deux livreurs ne peuvent pas prendre la même. */
    public static function attribuer(Livraison $livraison, User $livreur, bool $parDirection = false): bool
    {
        $pris = DB::transaction(function () use ($livraison, $livreur, $parDirection) {
            $livraison = Livraison::whereKey($livraison->id)->lockForUpdate()->first();
            $libre = $livraison->statut === Livraison::A_PRENDRE
                || ($parDirection && $livraison->statut === Livraison::ATTRIBUEE && ! self::recuperations($livraison));
            if (! $libre) {
                return false;
            }
            $livraison->update(['statut' => Livraison::ATTRIBUEE, 'livreur_id' => $livreur->id, 'attribuee_le' => now()]);

            return true;
        });
        if ($pris) {
            $livraison->refresh()->load(['commandes.marchand.user', 'livreur']);
            foreach ($livraison->commandesActives() as $commande) {
                $commande->marchand->user?->notify(new LivraisonAttribuee($commande, $livreur));
            }
        }

        return $pris;
    }

    /** Le livreur rend la livraison tant qu'il n'a rien récupéré. */
    public static function liberer(Livraison $livraison): bool
    {
        if ($livraison->statut !== Livraison::ATTRIBUEE || self::recuperations($livraison) > 0) {
            return false;
        }
        $livraison->update(['statut' => Livraison::A_PRENDRE, 'livreur_id' => null, 'attribuee_le' => null]);
        Notification::send(self::livreurs(), new LivraisonAPrendre($livraison->load('quartier')));

        return true;
    }

    /** Nombre de commandes déjà remises au livreur par leurs marchands. */
    public static function recuperations(Livraison $livraison): int
    {
        return $livraison->commandes()->where('statut', StatutCommande::Livree->value)->count();
    }

    /**
     * Après la remise d'une commande au livreur, ou la fin d'une commande (annulée, expirée) :
     * tout est récupéré, la livraison part chez le client ; plus rien à livrer, elle s'annule.
     */
    public static function suivre(?Livraison $livraison): void
    {
        if ($livraison === null || ! in_array($livraison->statut, [Livraison::A_PRENDRE, Livraison::ATTRIBUEE], true)) {
            return;
        }
        $livraison->load('commandes');
        $ouvertes = $livraison->commandes->filter(fn (Commande $c) => $c->estOuverte())->count();
        $remises = $livraison->commandes->where('statut', StatutCommande::Livree)->count();

        if ($ouvertes === 0 && $remises === 0) {
            $livraison->update(['statut' => Livraison::ANNULEE, 'annulee_le' => now(), 'motif_annulation' => 'Aucune commande à livrer.']);

            return;
        }
        if ($ouvertes === 0 && $livraison->statut === Livraison::ATTRIBUEE) {
            $livraison->update(['statut' => Livraison::EN_ROUTE, 'en_route_le' => now()]);
            Sms::envoyer($livraison->client_telephone, MessagesSms::livraisonEnRoute($livraison->load(['livreur', 'commandes.panier'])), 'livraison');
        }
    }

    /** Remise au client : le code qu'il donne prouve la livraison. */
    public static function livrer(Livraison $livraison, string $code): bool
    {
        if ($livraison->statut !== Livraison::EN_ROUTE || ! hash_equals($livraison->code_remise, preg_replace('/\D/', '', $code))) {
            return false;
        }
        $livraison->update(['statut' => Livraison::LIVREE, 'livree_le' => now()]);

        return true;
    }

    /** La direction annule : les commandes redeviennent des retraits au marché. */
    public static function annuler(Livraison $livraison, string $motif): bool
    {
        if (! in_array($livraison->statut, [Livraison::A_PRENDRE, Livraison::ATTRIBUEE], true) || self::recuperations($livraison) > 0) {
            return false;
        }
        $livraison->loadMissing('commandes.panier');
        $livraison->update(['statut' => Livraison::ANNULEE, 'annulee_le' => now(), 'motif_annulation' => $motif]);
        $livraison->commandes()->update(['livraison_id' => null]);
        Sms::envoyer($livraison->client_telephone, MessagesSms::livraisonAnnulee($livraison), 'livraison');

        return true;
    }
}
