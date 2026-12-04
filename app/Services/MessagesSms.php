<?php

namespace App\Services;

use App\Enums\StatutMarchand;
use App\Models\Annonce;
use App\Models\Commande;
use App\Models\Livraison;
use App\Models\Marchand;
use App\Models\Marche;
use App\Models\Paiement;
use App\Models\Remboursement;
use App\Models\Reversement;
use Illuminate\Support\Str;

/** Textes des SMS, courts : un SMS compte 160 caractères. */
class MessagesSms
{
    public static function nouvelleCommande(Commande $c): string
    {
        $n = $c->lignes()->count();
        $passage = $c->heure_passage ? ', passage '.mb_strtolower($c->heure_passage) : '';

        return "KIYèKOU : nouvelle commande {$c->code} de {$c->client_nom} (".tel($c->client_telephone)."), {$n} article".($n > 1 ? 's' : '').$passage.'.';
    }

    public static function commandePrete(Commande $c): string
    {
        $code = $c->panier?->code ?? $c->code;

        return "KIYèKOU : votre commande {$c->code} vous attend chez {$c->marchand->nom_commercial}. Total : ".fcfa($c->totalAffiche()).'. Au retrait, montrez votre QR code : '.route('commande.suivi', $code);
    }

    public static function annuleeParClient(Commande $c): string
    {
        return "KIYèKOU : {$c->client_nom} a annulé sa commande {$c->code}.";
    }

    public static function annuleeParMarchand(Commande $c): string
    {
        return "KIYèKOU : {$c->marchand->nom_commercial} a annulé votre commande {$c->code}. Motif : {$c->motif_annulation}.";
    }

    public static function expirationClient(Commande $c): string
    {
        return "KIYèKOU : votre commande {$c->code} chez {$c->marchand->nom_commercial} expire le ".$c->limite_retrait->format('d/m à H\hi').'. Pensez à la retirer.';
    }

    public static function expirationMarchand(Commande $c): string
    {
        return "KIYèKOU : la commande {$c->code} de {$c->client_nom} (".tel($c->client_telephone).') expire le '.$c->limite_retrait->format('d/m à H\hi').'. Appelez le client.';
    }

    public static function decisionFiche(Marchand $m, ?string $precision = null): string
    {
        if ($precision) {
            return "KIYèKOU : {$precision}";
        }

        return match ($m->statut) {
            StatutMarchand::Actif => "KIYèKOU : votre fiche {$m->nom_commercial} est validée, votre vitrine est visible. Connectez-vous avec le ".tel($m->user->telephone).' et votre code secret.',
            StatutMarchand::Refuse => "KIYèKOU : votre inscription {$m->nom_commercial} n'est pas validée. Motif : {$m->motif_statut}. Corrigez votre fiche dans votre espace.",
            StatutMarchand::Suspendu => "KIYèKOU : votre compte marchand {$m->nom_commercial} est suspendu. Motif : {$m->motif_statut}. Contactez la direction du marché.",
            StatutMarchand::EnAttente => "KIYèKOU : votre fiche {$m->nom_commercial} attend la validation de la direction du marché.",
        };
    }

    public static function identifiants(Marchand $m, string $code, bool $nouveauCode = false): string
    {
        if ($nouveauCode) {
            return 'KIYèKOU : votre nouveau code secret est '.$code.'. Connexion avec le '.tel($m->user->telephone).' : '.route('connexion');
        }

        return "KIYèKOU : bienvenue ! Votre vitrine {$m->nom_commercial} est en ligne. Connexion avec le ".tel($m->user->telephone).', code secret '.$code.' : '.route('connexion');
    }

    public static function paiementRecu(Paiement $p): string
    {
        return 'KIYèKOU : paiement de '.fcfa($p->montant).' reçu par '.$p->libelleReseau().' pour '.$p->codeObjet()
            .'. Rien à payer au retrait. Ticket : '.route('commande.suivi', $p->codeObjet());
    }

    public static function remboursement(Remboursement $r): string
    {
        return 'KIYèKOU : la direction du marché vous a remboursé '.fcfa($r->montant).' sur votre numéro '.$r->paiement->libelleReseau()
            .' (commande '.$r->commande?->code.').';
    }

    public static function reversement(Reversement $r): string
    {
        return 'KIYèKOU : la direction du marché vous a reversé '.fcfa($r->montant).' ('.$r->libelleMoyen().') pour vos ventes payées en ligne.'
            .' Détail dans votre espace, « Mon argent ».';
    }

    public static function livraisonEnRoute(Livraison $l): string
    {
        $livreur = $l->livreur;

        return 'KIYèKOU : votre commande '.$l->code().' est en route avec '.$livreur?->prenoms.' ('.tel($livreur?->telephone).').'
            .' Donnez-lui le code '.$l->code_remise.' à la réception. Frais : '.fcfa($l->frais).'.';
    }

    public static function livraisonAnnulee(Livraison $l): string
    {
        return 'KIYèKOU : la livraison de votre commande '.$l->code().' est annulée ('.$l->motif_annulation.'). Vous pouvez la retirer au marché.';
    }

    public static function annonce(Annonce $a): string
    {
        return "KIYèKOU, direction du marché : {$a->titre}. ".Str::limit(preg_replace('/\s+/', ' ', $a->texte), 110);
    }

    public static function marchandSuspendu(Commande $c): string
    {
        $direction = Marche::courant()->telephone_contact;

        return "KIYèKOU : {$c->marchand->nom_commercial} est suspendu par la direction du marché. Votre commande {$c->code} ne peut pas être retirée."
            .($direction ? ' Direction : '.tel($direction).'.' : '');
    }
}
