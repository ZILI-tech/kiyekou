<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Commande;
use App\Models\Signalement;
use App\Models\Vente;
use App\Models\VisiteMarchand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreeDesDonnees;
use Tests\TestCase;

/** Espace marchand du lot 2 : MAR-06 à MAR-08, INS-09, signalement d'un client (DIR-11). */
class MarchandLot2Test extends TestCase
{
    use CreeDesDonnees, RefreshDatabase;

    public function test_alerte_de_stock_bas_une_seule_fois_jusqu_au_reapprovisionnement(): void
    {
        $this->listes();
        $abla = $this->marchand('91000003', ['installation' => 'boutique']);
        $lait = $this->marchandise($abla, 'Lait en poudre', 100, 6, 'sachet', 'Alimentaire (épicerie)');
        $lait->update(['seuil_alerte' => 5]);
        $this->actingAs($abla->user);

        $this->post(route('marchand.ventes.store'), ['marchandise_id' => $lait->id, 'quantite' => 1]);
        $this->assertEquals(5, $lait->fresh()->quantite);
        $this->assertSame(1, $abla->user->notifications()->where('data', 'like', '%Stock bas%')->count());

        $this->post(route('marchand.ventes.store'), ['marchandise_id' => $lait->id, 'quantite' => 1]);
        $this->assertSame(1, $abla->user->notifications()->count(), 'Pas de deuxième alerte tant que le stock reste bas.');
        $this->get(route('marchand.tableau'))->assertOk()->assertSee('Stock à refaire')->assertSee('Lait en poudre');
        $this->get(route('marchand.marchandises.index'))->assertOk()->assertSee('Stock bas');

        // Réapprovisionnée : l'alerte pourra revenir à la prochaine baisse.
        $this->post(route('marchand.marchandises.rapide'), ['m' => [$lait->id => ['prix' => 100, 'quantite' => 30, 'disponible' => 1]]]);
        $this->assertNull($lait->fresh()->alerte_stock_le);

        // Épuisée : une alerte, et la marchandise n'est plus proposée.
        $this->post(route('marchand.ventes.store'), ['marchandise_id' => $lait->id, 'quantite' => 30]);
        $this->assertFalse($lait->fresh()->disponible);
        $this->assertTrue($abla->user->notifications()->get()->contains(fn ($n) => str_contains($n->data['message'], 'est épuisée')));
    }

    public function test_historique_des_ventes_par_periode_et_export(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001', ['nom_commercial' => 'Étal Ama']);
        foreach ([[now()->subDays(1), 1000], [now()->subDays(3), 500], [now()->subDays(20), 9999]] as [$date, $montant]) {
            Vente::create(['marchand_id' => $ama->id, 'origine' => Vente::DIRECTE, 'montant' => $montant, 'vendu_le' => $date])
                ->lignes()->create(['designation' => 'Riz', 'quantite' => 1, 'montant' => $montant]);
        }
        $this->actingAs($ama->user);

        $this->get(route('marchand.ventes.index'))->assertOk()->assertSee('2 ventes')->assertDontSee('9 999');
        $this->get(route('marchand.ventes.index', ['du' => now()->subDays(30)->toDateString(), 'au' => now()->toDateString()]))
            ->assertOk()->assertSee('3 ventes');

        $export = $this->get(route('marchand.ventes.export', ['du' => now()->subDays(7)->toDateString()]));
        $export->assertOk();
        $this->assertStringContainsString('text/csv', $export->headers->get('Content-Type'));
        $contenu = $export->streamedContent();
        $this->assertStringContainsString('Date;Heure;Origine;Commande;Articles', $contenu);
        $this->assertStringContainsString('1 x Riz', $contenu);
        $this->assertStringNotContainsString('9999', $contenu);
    }

    public function test_tableau_de_bord_meilleures_ventes_et_visibilite(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001');
        $riz = $this->marchandise($ama, 'Riz local', 400, null, 'bol', 'Céréales');
        $mais = $this->marchandise($ama, 'Maïs blanc', 300, null, 'bol', 'Céréales');
        foreach ([[$riz, 3], [$mais, 1], [$riz, 2]] as [$article, $quantite]) {
            Vente::create(['marchand_id' => $ama->id, 'origine' => Vente::DIRECTE, 'montant' => $article->prix * $quantite, 'vendu_le' => now()])
                ->lignes()->create(['marchandise_id' => $article->id, 'designation' => $article->designation, 'quantite' => $quantite, 'montant' => $article->prix * $quantite]);
        }
        VisiteMarchand::create(['marchand_id' => $ama->id, 'jour' => now()->toDateString(), 'vues' => 7, 'apparitions' => 31]);

        $this->actingAs($ama->user)->get(route('marchand.tableau'))->assertOk()
            ->assertSeeInOrder(['Vos meilleures ventes de la semaine', 'Riz local', '5 bols', 'Maïs blanc'])
            ->assertSeeInOrder(['Vues de la vitrine', '7', 'Apparitions dans la recherche', '31']);
        $this->get(route('marchand.statistiques'))->assertOk()->assertSee('Les plus vendues')->assertSee('Visibilité de votre vitrine');
    }

    public function test_carte_imprimable_avec_le_qr_code_de_la_vitrine(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001', ['nom_commercial' => 'Étal Ama, céréales']);

        $this->actingAs($ama->user)->get(route('marchand.carte'))->assertOk()
            ->assertSee('Étal Ama, céréales')->assertSee('<svg', false)->assertSee('Scannez pour voir mes prix', false);
        $this->get(route('agent.carte', $ama))->assertForbidden();

        $this->actingAs($this->compte(Role::Agent, '90000002'))->get(route('agent.carte', $ama))->assertOk()->assertSee('Étal Ama, céréales');
    }

    public function test_le_marchand_signale_un_client_a_la_direction(): void
    {
        $this->listes();
        $direction = $this->compte(Role::Direction, '90000001');
        $fati = $this->marchand('91000002');
        $tomate = $this->marchandise($fati, 'Tomate fraîche', 200);
        $this->post(route('commande.enregistrer', $fati), ['articles' => [$tomate->id => 1], 'client_nom' => 'Komi', 'client_telephone' => '93334455']);
        $commande = Commande::firstOrFail();

        $this->actingAs($fati->user)->post(route('marchand.commandes.signaler', $commande->code), [
            'motif_signalement' => 'absent', 'details' => 'Jamais venu.',
        ])->assertSessionHas('succes');

        $signalement = Signalement::firstOrFail();
        $this->assertSame('93334455', $signalement->telephone);
        $this->assertSame(Signalement::OUVERT, $signalement->statut);
        $this->assertSame(1, $direction->notifications()->count());
        $this->get(route('marchand.commandes.show', $commande->code))->assertSee('Vous avez signalé ce client');

        $this->post(route('marchand.commandes.signaler', $commande->code), ['motif_signalement' => 'autre'])->assertSessionHas('erreur');
        $this->actingAs($this->marchand('91000009')->user)
            ->post(route('marchand.commandes.signaler', $commande->code), ['motif_signalement' => 'autre'])->assertNotFound();
    }
}
