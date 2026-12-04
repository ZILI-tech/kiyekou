<?php

namespace App\Support;

class Typographie
{
    public const INSECABLE = "\u{00A0}";

    /**
     * Le texte affiché d'une page HTML : tout ce qui n'est ni commentaire, ni bloc à laisser tel quel
     * (script, style, saisie, code, option de liste), ni balise. Les attributs entre guillemets sont
     * sautés d'un bloc, pour qu'un « > » dans une expression Alpine ne coupe pas la balise.
     */
    private const TEXTE_AFFICHE = '~(?:<!--.*?-->'
        .'|<(script|style|textarea|pre|code|option)\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>.*?</\1\s*>'
        .'|<[a-zA-Z/!?](?:[^>"\']|"[^"]*"|\'[^\']*\')*>)(*SKIP)(*FAIL)'
        .'|[^<]+~is';

    /** Espaces insécables dans le texte d'une page HTML, sans toucher au balisage. */
    public static function html(string $html): string
    {
        return preg_replace_callback(self::TEXTE_AFFICHE, fn (array $m) => self::texte($m[0]), $html) ?? $html;
    }

    /** Espaces insécables dans un texte brut : avant « : ; ! ? % » » et après « « ». */
    public static function texte(string $texte): string
    {
        if (! preg_match('/[:;!?%»«]/u', $texte)) {
            return $texte;
        }

        return preg_replace(
            ['/[ \t\r\n]+([:;!?%»])/u', '/«[ \t\r\n]+/u'],
            [self::INSECABLE.'$1', '«'.self::INSECABLE],
            $texte,
        ) ?? $texte;
    }
}
