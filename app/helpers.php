<?php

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
