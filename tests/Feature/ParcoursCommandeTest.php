<?php

namespace Tests\Feature;

use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Models\Vente;
use App\Notifications\NouvelleCommande;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\CreeDesDonnees;
use Tests\TestCase;

/** Parcours 2 et 3 du cahier des charges : commande avec liste libre, préparation, retrait par scan. */
class ParcoursCommandeTest extends TestCase
{
    use CreeDesDonnees, RefreshDatabase;

    public function test_commande_complete_de_la_vitrine_au_retrait(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001');
        $gari = $this->marchandise($ama, 'Gari blanc', 300, 10, 'bol');

        // Le client commande 2 bols de gari et une ligne libre, sans compte.
        $reponse = $this->post(route('commande.enregistrer', $ama), [
            'articles' => [$gari->id => 2],
            'libres' => [['designation' => '1 tas de piment', 'quantite' => 1, 'unite' => 'tas']],
            'client_nom' => 'Kossi',
            'client_telephone' => '+228 92 00 00 01',
            'heure_passage' => 'Vers midi',
        ]);

        $commande = Commande::firstOrFail();
        $reponse->assertRedirect(route('commande.suivi', $commande->code));
        $this->assertMatchesRegularExpression('/^KYK-[A-HJ-NP-Z2-9]{6}$/', $commande->code);
        $this->assertSame('92000001', $commande->client_telephone);
        $this->assertSame(600, $commande->total_estime);
        $this->assertCount(2, $commande->lignes);
        $this->assertNull($commande->lignes->firstWhere('marchandise_id', null)->prix_unitaire);

        // Le marchand reçoit la notification avec les coordonnées du client.
        $notification = $ama->user->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString('92 00 00 01', $notification->data['message']);

        // La page de suivi montre le QR code, sans les coordonnées du client.
        $suivi = $this->get(route('commande.suivi', $commande->code));
        $suivi->assertOk()->assertSee('<svg', false)->assertSee($commande->code)->assertDontSee('92 00 00 01');

        // Le marchand accepte, fixe le prix de la ligne libre et marque la commande prête.
        $this->actingAs($ama->user);
        $this->post(route('marchand.commandes.accepter', $commande->code))->assertRedirect();
        $libre = $commande->lignes()->whereNull('marchandise_id')->first();

        $this->post(route('marchand.commandes.prete', $commande->code))->assertSessionHas('erreur');

        $this->post(route('marchand.commandes.enregistrer', $commande->code), [
            'lignes' => [$libre->id => ['prix_unitaire' => 50]],
            'suite' => 'prete',
        ])->assertRedirect();
        $commande->refresh();
        $this->assertSame(StatutCommande::Prete, $commande->statut);
        $this->assertSame(650, $commande->total_final);

        // Au retrait : le scan ouvre l'écran de retrait de ce marchand.
        $this->post(route('marchand.scanner.chercher'), ['code' => route('commande.suivi', $commande->code)])
            ->assertRedirect(route('marchand.commandes.show', ['commande' => $commande->code, 'scan' => 1]));
        $this->get(route('marchand.commandes.show', ['commande' => $commande->code, 'scan' => 1]))
            ->assertOk()->assertSee('Remettre au client');

        // Le QR code ouvert avec l'appareil photo du marchand mène au même écran.
        $this->get(route('commande.suivi', $commande->code))
            ->assertRedirect(route('marchand.commandes.show', ['commande' => $commande->code, 'scan' => 1]));

        $this->post(route('marchand.commandes.remettre', $commande->code))->assertRedirect();
        $commande->refresh();
        $this->assertSame(StatutCommande::Livree, $commande->statut);

        $vente = Vente::firstOrFail();
        $this->assertSame(650, $vente->montant);
        $this->assertSame(Vente::COMMANDE, $vente->origine);
        $this->assertEquals(8.0, $gari->fresh()->quantite, 'Le stock du gari baisse de 2 bols.');
    }

    public function test_le_scan_refuse_une_commande_d_un_autre_marchand(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001');
        $fati = $this->marchand('91000002');
        $tomate = $this->marchandise($fati, 'Tomate', 200);
        $this->post(route('commande.enregistrer', $fati), [
            'articles' => [$tomate->id => 1], 'client_nom' => 'Afi', 'client_telephone' => '93000000',
        ]);
        $commande = Commande::firstOrFail();

        $this->actingAs($ama->user)
            ->post(route('marchand.scanner.chercher'), ['code' => $commande->code])
            ->assertSessionHasErrors('code');
        $this->get(route('marchand.commandes.show', $commande->code))->assertNotFound();

        // Ouvert par un autre marchand, le lien du QR code montre la page publique, sans données du client.
        $this->get(route('commande.suivi', $commande->code))->assertOk()->assertDontSee('93 00 00 00');
    }

    public function test_une_commande_vide_est_refusee(): void
    {
        $this->listes();
        $ama = $this->marchand();
        $this->post(route('commande.enregistrer', $ama), ['client_nom' => 'Kossi', 'client_telephone' => '92000001'])
            ->assertSessionHasErrors('articles');
        $this->assertSame(0, Commande::count());
    }

    public function test_un_numero_ne_peut_pas_avoir_plus_de_trois_commandes_ouvertes(): void
    {
        Notification::fake();
        $this->listes();
        $ama = $this->marchand();
        $riz = $this->marchandise($ama, 'Riz', 400, null, 'bol', 'Céréales');
        $donnees = ['articles' => [$riz->id => 1], 'client_nom' => 'Kossi', 'client_telephone' => '92000001'];

        foreach (range(1, 3) as $i) {
            $this->post(route('commande.enregistrer', $ama), $donnees)->assertSessionHasNoErrors();
        }
        $this->post(route('commande.enregistrer', $ama), $donnees)->assertSessionHasErrors('client_telephone');
        $this->assertSame(3, Commande::count());
        Notification::assertSentTimes(NouvelleCommande::class, 3);
    }

    public function test_le_client_annule_tant_que_la_commande_est_nouvelle(): void
    {
        $this->listes();
        $ama = $this->marchand();
        $riz = $this->marchandise($ama, 'Riz', 400);
        $this->post(route('commande.enregistrer', $ama), ['articles' => [$riz->id => 1], 'client_nom' => 'K', 'client_telephone' => '92000001']);
        $commande = Commande::firstOrFail();

        $this->post(route('commande.annuler', $commande->code))->assertSessionHas('succes');
        $this->assertSame(StatutCommande::Annulee, $commande->fresh()->statut);
        $this->assertSame('client', $commande->fresh()->annulee_par);
    }

    public function test_les_commandes_non_retirees_expirent(): void
    {
        $this->listes();
        $ama = $this->marchand();
        $riz = $this->marchandise($ama, 'Riz', 400);
        $this->post(route('commande.enregistrer', $ama), ['articles' => [$riz->id => 1], 'client_nom' => 'K', 'client_telephone' => '92000001']);
        $commande = Commande::firstOrFail();

        $this->travel(49)->hours();
        $this->artisan('kiyekou:expirer-commandes')->assertSuccessful();

        $this->assertSame(StatutCommande::Expiree, $commande->fresh()->statut);
        $this->assertTrue($ama->user->notifications()->where('data', 'like', '%a expir%')->exists());
    }
}
