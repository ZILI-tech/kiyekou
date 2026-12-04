<?php

namespace App\Services;

use App\Models\Marche;
use App\Models\SmsEnvoi;
use App\Support\Telephone;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * SMS du lot 2 (INS-10, CMD-15 et tableau des notifications). Un SMS qui échoue
 * ne bloque jamais l'action en cours : il est noté « Échec » dans le journal.
 */
class Sms
{
    /** Événements qui envoient un SMS, réglables dans les paramètres du marché. */
    public const EVENEMENTS = [
        'nouvelle_commande' => ['Nouvelle commande', 'au marchand'],
        'commande_prete' => ['Commande prête', 'au client'],
        'commande_annulee' => ['Commande annulée', "à l'autre partie : le marchand ou le client"],
        'expiration_proche' => ["Commande proche de l'expiration", 'au marchand et au client'],
        'inscription' => ['Décision sur une fiche marchand', 'validation, refus ou suspension, au marchand'],
        'identifiants' => ['Identifiants de connexion', 'au marchand inscrit par un agent, et après un nouveau code secret'],
        'marchand_suspendu' => ['Marchand suspendu', 'aux clients de ses commandes en cours'],
        'annonce' => ['Annonce de la direction', 'aux marchands visés, quand la direction coche « Envoyer aussi par SMS »'],
        'paiement' => ['Paiement reçu', 'au client, après un paiement Mixx by Yas ou Flooz'],
        'remboursement' => ['Remboursement envoyé', 'au client'],
        'reversement' => ['Reversement au marchand', 'au marchand, quand la direction lui reverse ses ventes payées en ligne'],
        'livraison' => ['Livraison en route', 'au client, avec le nom du livreur et le code de remise'],
    ];

    /** Caractères de l'alphabet GSM : un SMS en GSM compte 160 caractères, sinon 70. */
    private const GSM = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";

    private const GSM_ETENDU = '^{}\\[~]|€';

    private const REMPLACEMENTS = [
        'ê' => 'e', 'ë' => 'e', 'â' => 'a', 'á' => 'a', 'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ô' => 'o', 'ó' => 'o',
        'û' => 'u', 'ú' => 'u', 'ç' => 'c', 'ÿ' => 'y', 'œ' => 'oe', 'Œ' => 'OE', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'À' => 'A', 'Â' => 'A', 'Î' => 'I', 'Ï' => 'I', 'Ô' => 'O', 'Û' => 'U', 'Ù' => 'U',
        '’' => "'", '‘' => "'", '“' => '"', '”' => '"', '«' => '"', '»' => '"', '–' => '-', '—' => '-', '…' => '...',
        "\u{00A0}" => ' ', "\u{202F}" => ' ',
    ];

    public static function pilote(): string
    {
        return config('kiyekou.sms.pilote') === 'http' ? 'http' : 'journal';
    }

    /**
     * Prépare un SMS et, avec le pilote « http », l'envoie au fournisseur. Un $secret (code de connexion)
     * part dans le SMS mais reste masqué dans le journal, que la direction peut consulter.
     */
    public static function envoyer(?string $telephone, string $message, string $evenement, ?string $secret = null): ?SmsEnvoi
    {
        $numero = Telephone::normaliser($telephone);
        if (strlen($numero) !== 8) {
            return null;
        }
        if ($evenement !== 'test' && ! Marche::courant()->smsPour($evenement)) {
            return null;
        }

        $texte = self::texteGsm($message);
        $pilote = self::pilote();
        $envoi = SmsEnvoi::create([
            'telephone' => $numero,
            'message' => self::masquer($texte, $secret),
            'evenement' => $evenement,
            'statut' => SmsEnvoi::SIMULE,
            'segments' => self::segments($texte),
            'pilote' => $pilote,
        ]);

        if ($pilote === 'http') {
            try {
                $reponse = self::requete($numero, $texte);
                $envoi->update([
                    'statut' => $reponse->successful() ? SmsEnvoi::ENVOYE : SmsEnvoi::ECHEC,
                    'reponse' => Str::limit(self::masquer($reponse->status().' '.$reponse->body(), $secret), 500),
                ]);
            } catch (\Throwable $e) {
                $envoi->update(['statut' => SmsEnvoi::ECHEC, 'reponse' => Str::limit(self::masquer($e->getMessage(), $secret), 500)]);
                Log::warning('SMS non envoyé au '.$numero.' : '.$e->getMessage());
            }
        }

        return $envoi;
    }

    private static function masquer(string $texte, ?string $secret): string
    {
        return filled($secret) ? str_replace($secret, str_repeat('*', mb_strlen($secret)), $texte) : $texte;
    }

    /** Remplace les lettres hors de l'alphabet GSM (ê, ç, guillemets…) pour garder 160 caractères par SMS. */
    public static function texteGsm(string $texte): string
    {
        // Guillemets français « … » : les espaces intérieures disparaissent avec eux.
        $texte = preg_replace(['/«[\s\x{00A0}\x{202F}]*/u', '/[\s\x{00A0}\x{202F}]*»/u'], '"', $texte) ?? $texte;
        $texte = strtr(trim(preg_replace('/[ \t]+/u', ' ', $texte) ?? ''), self::REMPLACEMENTS);
        $resultat = '';
        foreach (mb_str_split($texte) as $caractere) {
            if (str_contains(self::GSM, $caractere) || str_contains(self::GSM_ETENDU, $caractere)) {
                $resultat .= $caractere;
            } else {
                $resultat .= Str::ascii($caractere);
            }
        }

        return $resultat;
    }

    /** Nombre de SMS facturés pour ce texte. */
    public static function segments(string $texte): int
    {
        $gsm = true;
        $longueur = 0;
        foreach (mb_str_split($texte) as $caractere) {
            if (str_contains(self::GSM_ETENDU, $caractere)) {
                $longueur += 2;
            } elseif (str_contains(self::GSM, $caractere)) {
                $longueur++;
            } else {
                $gsm = false;
                $longueur++;
            }
        }
        if ($gsm) {
            return $longueur <= 160 ? 1 : (int) ceil($longueur / 153);
        }

        return $longueur <= 70 ? 1 : (int) ceil($longueur / 67);
    }

    private static function requete(string $numero, string $texte): Response
    {
        $c = config('kiyekou.sms.http');
        if (blank($c['url'] ?? null)) {
            throw new \RuntimeException("SMS_HTTP_URL n'est pas renseigné dans le fichier .env.");
        }

        $destinataire = match ((string) ($c['format_numero'] ?? '+228')) {
            '+228' => '+228'.$numero,
            '228' => '228'.$numero,
            '00228' => '00228'.$numero,
            default => $numero,
        };
        $donnees = json_decode((string) ($c['champs_fixes'] ?? ''), true) ?: [];
        $donnees[$c['champ_numero'] ?: 'to'] = $destinataire;
        $donnees[$c['champ_message'] ?: 'message'] = $texte;
        if (filled($c['champ_expediteur'] ?? null) && filled(config('kiyekou.sms.expediteur'))) {
            $donnees[$c['champ_expediteur']] = config('kiyekou.sms.expediteur');
        }

        $requete = Http::timeout(max(2, (int) ($c['delai'] ?? 8)))->acceptJson();
        if (filled($c['jeton'] ?? null)) {
            $requete = $requete->withHeaders([($c['entete_jeton'] ?: 'Authorization') => ($c['prefixe_jeton'] ?? '').$c['jeton']]);
        }

        return match (strtolower((string) ($c['format'] ?? 'json'))) {
            'form' => $requete->asForm()->post($c['url'], $donnees),
            'query' => $requete->get($c['url'], $donnees),
            default => $requete->asJson()->post($c['url'], $donnees),
        };
    }
}
