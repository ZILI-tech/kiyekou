<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreeDesDonnees;
use Tests\TestCase;

/** Consultation hors connexion (lot 3) : page de secours, bandeau, règles du service worker. */
class HorsConnexionTest extends TestCase
{
    use CreeDesDonnees;
    use RefreshDatabase;

    public function test_page_de_secours_et_bandeau(): void
    {
        $this->listes();

        $this->get(route('hors-connexion'))->assertOk()
            ->assertSee('Pas de connexion internet')
            ->assertSee('pagesEnregistrees(', false)
            ->assertDontSee('x-data="reseau"', false);

        // Chaque page porte le bandeau de connexion et les marques qui retirent les messages des copies.
        $this->withSession(['succes' => 'Commande envoyée'])->get(route('accueil'))->assertOk()
            ->assertSee('x-data="reseau"', false)
            ->assertSee('<!--flash-->', false)
            ->assertSee('<!--/flash-->', false);
    }

    public function test_le_service_worker_ne_garde_que_les_pages_publiques(): void
    {
        $sw = file_get_contents(public_path('sw.js'));
        $app = file_get_contents(resource_path('js/app.js'));

        // Même nom de cache des deux côtés : la page de secours lit ce que le service worker enregistre.
        $this->assertStringContainsString('const PAGES = `kiyekou-pages-${VERSION}`', $sw);
        $this->assertStringContainsString("const VERSION = 'v1'", $sw);
        $this->assertStringContainsString("const CACHE_PAGES = 'kiyekou-pages-v1'", $app);

        preg_match('/const PAGES_PUBLIQUES = \[(.*?)\];/s', $sw, $liste);
        $this->assertNotEmpty($liste);
        foreach (['marchand\\/', 'direction', 'agent', 'livreur', 'mon-compte', 'panier', 'paiement', 'connexion', 'notifications', 'commander'] as $prive) {
            $this->assertStringNotContainsString($prive, $liste[1], "Le service worker ne doit pas enregistrer « {$prive} ».");
        }
        // Une expression JavaScript par ligne, de la forme /^...$/ : on la reprend telle quelle en PHP.
        $motifs = collect(explode("\n", $liste[1]))->map(fn ($ligne) => trim($ligne, " ,\r"))->filter()
            ->map(fn ($ligne) => '~'.substr($ligne, 1, -1).'~');
        $this->assertCount(8, $motifs);
        $publique = fn (string $chemin) => $motifs->contains(fn ($motif) => preg_match($motif, $chemin) === 1);

        foreach (['/', '/recherche', '/categories', '/categories/cereales', '/marchands/12', '/c/KYK-AB12', '/plan', '/assistant', '/suivi'] as $chemin) {
            $this->assertTrue($publique($chemin), "{$chemin} devrait être gardée hors connexion.");
        }
        foreach (['/marchand', '/marchands/12/commander', '/mon-compte', '/panier', '/paiement/KP-1', '/c/KYK-AB12/statut', '/livreur', '/direction/prix', '/connexion'] as $chemin) {
            $this->assertFalse($publique($chemin), "{$chemin} ne doit pas être gardée hors connexion.");
        }
    }
}
