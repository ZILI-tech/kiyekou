<?php

namespace Tests\Unit;

use App\Support\Typographie;
use PHPUnit\Framework\TestCase;

class TypographieTest extends TestCase
{
    private const I = Typographie::INSECABLE;

    public function test_espaces_insecables_dans_le_texte_affiche(): void
    {
        $html = '<p>Direction du marché : <strong>90 00 00 01</strong> ; fin !</p>'
            ."<p>Quand passez-vous ? (38 %) Cochez « Indisponible ».</p><p>Texte\n   : à la ligne</p>";

        $this->assertSame(
            '<p>Direction du marché'.self::I.': <strong>90 00 00 01</strong>'.self::I.'; fin'.self::I.'!</p>'
            .'<p>Quand passez-vous'.self::I.'? (38'.self::I.'%) Cochez «'.self::I.'Indisponible'.self::I.'».</p><p>Texte'.self::I.': à la ligne</p>',
            Typographie::html($html),
        );
    }

    public function test_balisage_scripts_et_saisies_intacts(): void
    {
        $html = '<head><style>a:hover { color: red; }</style><script>const x = a ? b : c;</script></head>'
            .'<button x-show="n > 0 ? \'oui : non\' : \'x\'" aria-label="Mon panier : 3 articles">Ok</button>'
            .'<textarea name="note">a : b</textarea><select><option>Choix : 1</option></select>'
            .'<code>a : b</code><!-- note : x ? -->';

        $this->assertSame($html, Typographie::html($html));
    }
}
