<?php

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/*
 * Petites fonctions d'affichage utilisées dans les vues.
 */

if (! function_exists('fcfa')) {
    /** 1250 → « 1 250 F » (espaces insécables). */
    function fcfa(int|float|null $montant): string
    {
        if ($montant === null) {
            return '—';
        }

        return number_format((float) $montant, 0, ',', "\u{00A0}")."\u{00A0}F";
    }
}

if (! function_exists('qte')) {
    /** 2.00 → « 2 », 1.50 → « 1,5 ». */
    function qte(int|float|string|null $quantite): string
    {
        if ($quantite === null || $quantite === '') {
            return '';
        }
        $quantite = (float) $quantite;
        if (fmod($quantite, 1.0) === 0.0) {
            return number_format($quantite, 0, ',', "\u{00A0}");
        }

        return rtrim(rtrim(number_format($quantite, 2, ',', "\u{00A0}"), '0'), ',');
    }
}

if (! function_exists('qte_unite')) {
    /** Quantité suivie de son unité, accordée : « 2 bols », « 1 tas », « 1,5 kilogramme ». */
    function qte_unite(int|float|string|null $quantite, ?string $unite): string
    {
        $texte = qte($quantite);
        $unite = trim((string) $unite);
        if ($unite === '') {
            return $texte;
        }
        if ((float) $quantite >= 2) {
            // On accorde le premier mot (« sac de 25 kg » → « sacs de 25 kg »), sauf abréviations et mots déjà au pluriel.
            $unite = preg_replace_callback('/^(\p{L}{3,})(?=\s|$)/u', function (array $m) {
                return preg_match('/[sxz]$/u', $m[1]) ? $m[1] : $m[1].'s';
            }, $unite, 1);
        }

        return $texte.' '.$unite;
    }
}

if (! function_exists('saisie')) {
    /** Nombre pour un champ <input type="number"> : 2.00 → « 2 », 1.50 → « 1.5 ». */
    function saisie(int|float|string|null $nombre): string
    {
        if ($nombre === null || $nombre === '') {
            return '';
        }

        return rtrim(rtrim(number_format((float) $nombre, 2, '.', ''), '0'), '.');
    }
}

if (! function_exists('tel')) {
    /** 90123456 → « 90 12 34 56 ». */
    function tel(?string $numero): string
    {
        $chiffres = preg_replace('/\D/', '', (string) $numero);
        if (strlen($chiffres) === 8) {
            return trim(chunk_split($chiffres, 2, ' '));
        }

        return (string) $numero;
    }
}

if (! function_exists('tel_international')) {
    /** 90123456 → « 22890123456 », pour les liens WhatsApp et d'appel. */
    function tel_international(?string $numero): string
    {
        $chiffres = preg_replace('/\D/', '', (string) $numero);

        return strlen($chiffres) === 8 ? '228'.$chiffres : $chiffres;
    }
}

if (! function_exists('photo_url')) {
    /** Adresse publique d'une photo stockée sur le disque « public ». */
    function photo_url(?string $chemin): ?string
    {
        return $chemin ? asset('storage/'.$chemin) : null;
    }
}

if (! function_exists('html')) {
    /** Morceau de HTML sûr à insérer dans une phrase traduite (voir traduire_html). */
    function html(string $html): HtmlString
    {
        return new HtmlString($html);
    }
}

if (! function_exists('traduire_html')) {
    /**
     * Phrase traduite qui contient du HTML (« donnez le code <strong>KYK-…</strong> ») : la traduction
     * est échappée, seules les valeurs passées avec html() restent du HTML, les autres sont échappées.
     *
     * @param  array<string, string|int|float|Htmlable|null>  $remplacements
     */
    function traduire_html(string $cle, array $remplacements = []): HtmlString
    {
        $ligne = e(__($cle));
        uksort($remplacements, fn ($a, $b) => strlen((string) $b) <=> strlen((string) $a));
        foreach ($remplacements as $nom => $valeur) {
            $ligne = str_replace(':'.$nom, $valeur instanceof Htmlable ? $valeur->toHtml() : e((string) $valeur), $ligne);
        }

        return new HtmlString($ligne);
    }
}

if (! function_exists('a_traduire')) {
    /**
     * Marque un texte de l'interface qui sera traduit plus tard, à l'affichage (notification gardée en base,
     * texte choisi parmi plusieurs) : rendu tel quel, il est repéré par « php artisan kiyekou:textes ».
     */
    function a_traduire(string $texte): string
    {
        return $texte;
    }
}
