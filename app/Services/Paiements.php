<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Models\Marche;
use App\Models\Mouvement;
use App\Models\Paiement;
use App\Models\Panier;
use App\Models\Remboursement;
use App\Models\User;
use App\Notifications\CommandePayee;
use App\Notifications\RemboursementAFaire;
use App\Services\Paiement\Demande;
use App\Services\Paiement\Passerelle;
use App\Services\Paiement\Simulation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Paiement Mixx by Yas et Flooz (lot 3). Le client paie une commande, ou d'un coup toutes les
 * commandes ouvertes d'un panier ; l'argent arrive sur le compte du marché. À la remise, la vente
 * s'inscrit au compte du marchand, que la direction lui reverse. Ce qui n'est pas remis
 * (annulation, expiration, article indisponible) est rendu au client par la direction.
 */
class Paiements
{
    public static function pilote(): string
    {
        return (string) config('kiyekou.paiement.pilote', 'simulation');
    }

    public static function simulation(): bool
    {
        return self::pilote() === 'simulation';
    }

    /** Paiement proposé aux clients : activé par la direction, et jamais en simulation sur un vrai serveur. */
    public static function disponible(): bool
    {
        return Marche::courant()->paiement_en_ligne && ! (self::simulation() && app()->isProduction());
    }

    public static function passerelle(): Passerelle
    {
        $pilote = self::pilote();
        if ($pilote === 'simulation') {
            return new Simulation;
        }
        abort_unless(app()->bound('paiement.passerelle.'.$pilote), 500, 'Pilote de paiement inconnu : '.$pilote);

        return app('paiement.passerelle.'.$pilote);
    }

    /** Montant d'une commande payable maintenant : ouverte, pas encore payée, tous les prix connus. */
    public static function montantCommande(Commande $commande): ?int
    {
        if (! $commande->estOuverte() || $commande->estPayee()) {
            return null;
        }
        $commande->loadMissing('lignes');
        if ($commande->aDesPrixManquants()) {
            return null;
        }
        $total = $commande->totalCalcule();

        return $total > 0 ? $total : null;
    }

    /**
     * Ce que le client peut payer maintenant : la commande, ou les commandes ouvertes et non payées
     * du panier. Null si tout est payé, terminé, ou si un marchand n'a pas encore fixé ses prix.
     *
     * @return array{montant: int, repartition: Collection<int, int>}|null
     */
    public static function aPayer(Commande|Panier $objet): ?array
    {
        $commandes = $objet instanceof Panier ? $objet->commandes()->with('lignes')->get() : collect([$objet]);
        $ouvertes = $commandes->filter(fn (Commande $c) => $c->estOuverte() && ! $c->estPayee());
        if ($ouvertes->isEmpty()) {
            return null;
        }
        $repartition = $ouvertes->mapWithKeys(fn (Commande $c) => [$c->id => self::montantCommande($c)]);
        if ($repartition->contains(fn ($montant) => $montant === null)) {
            return null;
        }

        return ['montant' => (int) $repartition->sum(), 'repartition' => $repartition];
    }

    /** Marchands qui doivent encore fixer un prix avant que le client puisse payer. */
    public static function prixEnAttente(Commande|Panier $objet): Collection
    {
        $commandes = $objet instanceof Panier ? $objet->commandes()->with(['lignes', 'marchand'])->get() : collect([$objet->loadMissing('lignes', 'marchand')]);

        return $commandes->filter(fn (Commande $c) => $c->estOuverte() && ! $c->estPayee() && $c->aDesPrixManquants())
            ->map(fn (Commande $c) => $c->marchand->nom_commercial)->values();
    }

    /** Ce que le ticket du client montre : payé, à payer, en attente de prix, remboursements. */
    public static function etatPourTicket(Commande|Panier $objet): array
    {
        $commandes = $objet instanceof Panier ? $objet->commandes : collect([$objet]);
        $payees = $commandes->filter(fn (Commande $c) => $c->estPayee());
        $disponible = self::disponible();

        return [
            'disponible' => $disponible,
            'a_payer' => $disponible ? self::aPayer($objet) : null,
            'prix_en_attente' => $disponible ? self::prixEnAttente($objet) : collect(),
            'dans_panier' => $objet instanceof Commande && $objet->panier_id !== null,
            'paye' => (int) $payees->sum('montant_paye'),
            'paiement' => $payees->sortByDesc('payee_le')->first()?->paiement,
            'remboursements' => Remboursement::whereIn('commande_id', $commandes->pluck('id'))->orderBy('id')->get(),
            'simulation' => self::simulation(),
        ];
    }

    /**
     * Crée le paiement et l'envoie à l'agrégateur.
     *
     * @return array{0: Paiement, 1: Demande}
     */
    public static function demarrer(Commande|Panier $objet, string $reseau, string $telephone): array
    {
        $aPayer = self::aPayer($objet);
        abort_if($aPayer === null, 409, __('Rien à payer pour l\'instant.'));

        $paiement = DB::transaction(function () use ($objet, $reseau, $telephone, $aPayer) {
            $paiement = Paiement::create([
                'reference' => Paiement::nouvelleReference(),
                'marche_id' => Marche::courant()->id,
                'commande_id' => $objet instanceof Commande ? $objet->id : null,
                'panier_id' => $objet instanceof Panier ? $objet->id : null,
                'montant' => $aPayer['montant'],
                'reseau' => $reseau,
                'telephone' => $telephone,
                'statut' => Paiement::EN_ATTENTE,
                'pilote' => self::pilote(),
            ]);
            foreach ($aPayer['repartition'] as $commandeId => $montant) {
                $paiement->commandes()->attach($commandeId, ['montant' => $montant]);
            }

            return $paiement;
        });

        $demande = self::passerelle()->demarrer($paiement);
        if ($demande->refus !== null) {
            $paiement->update(['statut' => Paiement::ECHOUE, 'message' => $demande->refus, 'confirme_le' => now()]);
        } elseif ($demande->referenceOperateur !== null) {
            $paiement->update(['reference_operateur' => $demande->referenceOperateur]);
        }

        return [$paiement, $demande];
    }

    /** Demande l'état à l'agrégateur au plus toutes les 10 secondes, et abandonne après le délai. */
    public static function actualiser(Paiement $paiement): Paiement
    {
        if ($paiement->statut !== Paiement::EN_ATTENTE) {
            return $paiement;
        }
        if ($paiement->verifie_le === null || $paiement->verifie_le->lt(now()->subSeconds(10))) {
            $paiement->update(['verifie_le' => now()]);
            $statut = self::passerelle()->verifier($paiement);
            if ($statut !== null) {
                self::confirmer($paiement, $statut);

                return $paiement->fresh();
            }
        }
        if ($paiement->created_at->lt(now()->subMinutes(max(1, (int) config('kiyekou.paiement.delai_minutes', 15))))) {
            self::confirmer($paiement, Paiement::EXPIRE, message: 'Paiement non validé à temps.');
        }

        return $paiement->fresh();
    }

    /**
     * Enregistre la réponse de l'agrégateur, une seule fois. Un paiement réussi marque les commandes
     * payées ; la part d'une commande terminée entre-temps est rendue au client.
     */
    public static function confirmer(Paiement $paiement, string $statut, ?string $referenceOperateur = null, ?string $message = null): void
    {
        $payees = collect();
        $confirme = DB::transaction(function () use ($paiement, $statut, $referenceOperateur, $message, &$payees) {
            $paiement = Paiement::whereKey($paiement->id)->lockForUpdate()->first();
            if ($paiement->statut !== Paiement::EN_ATTENTE) {
                return false;
            }
            $paiement->update([
                'statut' => $statut,
                'reference_operateur' => $referenceOperateur ?? $paiement->reference_operateur,
                'message' => $message,
                'confirme_le' => now(),
            ]);
            if ($statut !== Paiement::REUSSI) {
                return true;
            }

            foreach ($paiement->commandes()->get() as $commande) {
                $part = (int) $commande->pivot->montant;
                $commande = Commande::whereKey($commande->id)->lockForUpdate()->first();
                if ($commande->estOuverte() && ! $commande->estPayee()) {
                    $commande->update(['paiement_id' => $paiement->id, 'montant_paye' => $part, 'payee_le' => now()]);
                    $payees->push($commande);
                } else {
                    self::rembourser($paiement, $commande, $part, 'deja_fermee');
                }
            }

            return true;
        });

        if (! $confirme || $statut !== Paiement::REUSSI) {
            return;
        }
        foreach ($payees as $commande) {
            // Un article retiré pendant que le client payait : sa part lui revient.
            self::ajuster($commande);
            $commande->loadMissing('marchand.user');
            $commande->marchand->user?->notify(new CommandePayee($commande));
        }
        $paiement->refresh();
        Sms::envoyer($paiement->telephone, MessagesSms::paiementRecu($paiement), 'paiement');
    }

    /**
     * Après un changement sur une commande payée : ce que le client a payé en trop lui est rendu.
     * Annulée ou expirée, tout est rendu ; ouverte ou remise, ce qui dépasse le total des articles.
     */
    public static function ajuster(Commande $commande): ?Remboursement
    {
        if (! $commande->estPayee() || ! $commande->montant_paye) {
            return null;
        }
        $commande->load('lignes');
        $du = match (true) {
            in_array($commande->statut, [StatutCommande::Annulee, StatutCommande::Expiree], true) => 0,
            default => $commande->totalCalcule(),
        };
        $dejaRendu = (int) $commande->remboursements()->sum('montant');
        $aRendre = $commande->montant_paye - $du - $dejaRendu;
        if ($aRendre <= 0) {
            return null;
        }
        $motif = match ($commande->statut) {
            StatutCommande::Annulee => 'annulation',
            StatutCommande::Expiree => 'expiration',
            default => 'indisponible',
        };

        return self::rembourser($commande->paiement, $commande, $aRendre, $motif);
    }

    /** Ce qui reste payé une fois les remboursements déduits. */
    public static function netPaye(Commande $commande): int
    {
        return max(0, (int) $commande->montant_paye - (int) $commande->remboursements()->sum('montant'));
    }

    /** À la remise d'une commande payée en ligne, la vente s'inscrit au compte du marchand, frais déduits. */
    public static function crediter(Commande $commande): ?Mouvement
    {
        if (! $commande->estPayee() || Mouvement::where('commande_id', $commande->id)->where('type', Mouvement::VENTE)->exists()) {
            return null;
        }
        $net = self::netPaye($commande);
        if ($net <= 0) {
            return null;
        }
        $taux = (float) Marche::courant()->commission_paiement;
        $frais = (int) round($net * $taux / 100);

        return Mouvement::create([
            'marchand_id' => $commande->marchand_id,
            'type' => Mouvement::VENTE,
            'montant' => $net - $frais,
            'commande_id' => $commande->id,
            'libelle' => 'Commande '.$commande->code.' payée en ligne, '.fcfa($net)
                .($frais > 0 ? ', moins '.rtrim(rtrim(number_format($taux, 2, ',', ''), '0'), ',').' % de frais' : ''),
        ]);
    }

    private static function rembourser(?Paiement $paiement, Commande $commande, int $montant, string $motif): ?Remboursement
    {
        if ($paiement === null || $montant <= 0) {
            return null;
        }
        $remboursement = Remboursement::create([
            'paiement_id' => $paiement->id,
            'commande_id' => $commande->id,
            'montant' => $montant,
            'reseau' => $paiement->reseau,
            'telephone' => $paiement->telephone,
            'motif' => $motif,
            'statut' => Remboursement::A_FAIRE,
        ]);
        Notification::send(
            User::where('role', Role::Direction->value)->where('actif', true)->get(),
            new RemboursementAFaire($remboursement->load('commande')),
        );

        return $remboursement;
    }
}
