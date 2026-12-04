<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Models\Marche;
use App\Models\NumeroBloque;
use App\Models\Panier;
use App\Models\SmsEnvoi;
use App\Support\PanierSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreeDesDonnees;
use Tests\TestCase;

/** Panier chez plusieurs marchands, un seul QR code (CMD-14, RG-07, RG-09, RG-15, DIR-11). */
class PanierTest extends TestCase
{
    use CreeDesDonnees, RefreshDatabase;

    public function test_panier_chez_deux_marchands_avec_un_seul_qr_code(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001', ['nom_commercial' => 'Étal Ama']);
        $fati = $this->marchand('91000002', ['nom_commercial' => 'Chez Fati']);
        $autre = $this->marchand('91000009', ['nom_commercial' => 'Étal voisin']);
        $riz = $this->marchandise($ama, 'Riz local', 400, null, 'bol', 'Céréales');
        $tomate = $this->marchandise($fati, 'Tomate fraîche', 200);

        // Depuis la page de commande de chaque marchand : « Mettre dans mon panier ».
        $this->post(route('panier.ajouter', $ama), ['articles' => [$riz->id => 2]])->assertRedirect(route('panier'));
        $this->post(route('panier.ajouter', $fati), [
            'articles' => [$tomate->id => 1],
            'libres' => [['designation' => 'Gboma', 'quantite' => 2, 'unite' => 'botte']],
        ])->assertRedirect(route('panier'));

        $this->get(route('panier'))->assertOk()->assertSee('Étal Ama')->assertSee('Chez Fati')->assertSee('Gboma')
            ->assertSee('chez 2 marchands');
        $this->get(route('accueil'))->assertSee('Mon panier : 3 articles');

        $this->post(route('panier.commander'), ['client_nom' => 'Kossi', 'client_telephone' => '92000001', 'heure_passage' => 'Vers midi'])
            ->assertRedirect();

        $panier = Panier::with('commandes.lignes')->firstOrFail();
        $this->assertCount(2, $panier->commandes);
        $this->assertSame(1000, $panier->total_estime);
        $this->assertSame(Panier::PANIER, $panier->origine);
        $commandeAma = $panier->commandes->firstWhere('marchand_id', $ama->id);
        $commandeFati = $panier->commandes->firstWhere('marchand_id', $fati->id);
        $this->assertSame(800, $commandeAma->total_estime);
        $this->assertCount(2, $commandeFati->lignes, 'Tomate et ligne libre chez Fati.');
        $this->assertSame('Vers midi', $commandeFati->heure_passage);
        $this->assertSame(0, PanierSession::nombre(), 'Le panier est vidé après la commande.');

        // Chaque marchand est prévenu, dans son espace et par SMS.
        $this->assertSame(1, $ama->user->notifications()->count());
        $this->assertSame(1, $fati->user->notifications()->count());
        $this->assertSame(2, SmsEnvoi::where('evenement', 'nouvelle_commande')->count());

        // Le ticket du panier : un code, un QR code, aucune coordonnée du client (RG-09).
        $this->get(route('commande.suivi', $panier->code))->assertOk()
            ->assertSee($panier->code)->assertSee('<svg', false)->assertSee('Étal Ama')->assertDontSee('92 00 00 01');
        $this->get(route('commande.qr', $panier->code))->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->get(route('commande.statut', $panier->code))->assertOk()->assertJson(['statut' => 'nouvelle,nouvelle']);

        // Ama scanne le QR code du panier : sa propre commande s'ouvre.
        $this->actingAs($ama->user);
        $this->post(route('marchand.scanner.chercher'), ['code' => route('commande.suivi', $panier->code)])
            ->assertRedirect(route('marchand.commandes.show', ['commande' => $commandeAma->code, 'scan' => 1]));
        $this->get(route('commande.suivi', $panier->code))
            ->assertRedirect(route('marchand.commandes.show', ['commande' => $commandeAma->code, 'scan' => 1]));
        $this->get(route('marchand.commandes.show', $commandeAma->code))->assertOk()->assertSee('Commande d\'un panier', false)->assertSee($panier->code);

        // Un marchand absent du panier ne voit ni commande ni client.
        $this->actingAs($autre->user);
        $this->post(route('marchand.scanner.chercher'), ['code' => $panier->code])->assertSessionHasErrors('code');
        $this->get(route('commande.suivi', $panier->code))->assertOk()->assertDontSee('92 00 00 01');

        // Le client suit aussi le panier par son code.
        auth()->logout();
        $this->post(route('suivi.chercher'), ['code' => $panier->code])->assertRedirect(route('commande.suivi', $panier->code));
    }

    public function test_les_changements_de_la_page_du_panier_partent_avec_la_commande(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001');
        $riz = $this->marchandise($ama, 'Riz local', 400, null, 'bol', 'Céréales');
        $mais = $this->marchandise($ama, 'Maïs blanc', 300, null, 'bol', 'Céréales');
        $this->post(route('panier.ajouter', $ama), [
            'articles' => [$riz->id => 1, $mais->id => 1],
            'libres' => [['designation' => 'Sorgho', 'quantite' => 1, 'unite' => 'bol']],
        ]);

        $this->post(route('panier.commander'), [
            'articles' => [$riz->id => 3, $mais->id => 0],
            'libres_retirees' => [$ama->id.':0'],
            'client_nom' => 'Afi', 'client_telephone' => '93000000',
        ])->assertRedirect();

        $commande = Commande::with('lignes')->firstOrFail();
        $this->assertCount(1, $commande->lignes);
        $this->assertEquals(3, $commande->lignes->first()->quantite);
        $this->assertSame(1200, $commande->total_estime);
    }

    public function test_un_article_qui_n_est_plus_en_vente_sort_du_panier(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001');
        $riz = $this->marchandise($ama, 'Riz local', 400, null, 'bol', 'Céréales');
        $this->post(route('panier.ajouter', $ama), ['articles' => [$riz->id => 1]]);
        $riz->update(['disponible' => false]);

        $this->get(route('panier'))->assertOk()->assertSee("n'est plus disponible")->assertSee('Votre panier est vide');
    }

    public function test_un_panier_compte_pour_une_seule_commande_en_cours(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001');
        $fati = $this->marchand('91000002');
        $riz = $this->marchandise($ama, 'Riz local', 400, null, 'bol', 'Céréales');
        $tomate = $this->marchandise($fati, 'Tomate fraîche', 200);
        $client = ['client_nom' => 'Kossi', 'client_telephone' => '92000001'];

        $this->post(route('commande.enregistrer', $ama), ['articles' => [$riz->id => 1]] + $client)->assertSessionHasNoErrors();
        $this->post(route('commande.enregistrer', $fati), ['articles' => [$tomate->id => 1]] + $client)->assertSessionHasNoErrors();

        // Troisième achat : un panier chez deux marchands, soit deux commandes, compte pour un.
        $this->post(route('panier.ajouter', $ama), ['articles' => [$riz->id => 1]]);
        $this->post(route('panier.ajouter', $fati), ['articles' => [$tomate->id => 1]]);
        $this->post(route('panier.commander'), $client)->assertSessionHasNoErrors();
        $this->assertSame(4, Commande::count());

        // La limite de 3 achats en cours est atteinte.
        $this->post(route('commande.enregistrer', $ama), ['articles' => [$riz->id => 1]] + $client)->assertSessionHasErrors('client_telephone');
    }

    public function test_un_numero_bloque_ne_peut_plus_commander(): void
    {
        $this->listes();
        $this->compte(Role::Direction, '90000001');
        Marche::courant()->update(['telephone_contact' => '90000001']);
        $ama = $this->marchand('91000001');
        $riz = $this->marchandise($ama, 'Riz local', 400, null, 'bol', 'Céréales');
        NumeroBloque::create(['telephone' => '96001122', 'motif' => 'Fausses commandes']);

        $this->post(route('commande.enregistrer', $ama), ['articles' => [$riz->id => 1], 'client_nom' => 'X', 'client_telephone' => '96 00 11 22'])
            ->assertSessionHasErrors(['client_telephone' => 'Ce numéro ne peut plus passer de commande sur KIYèKOU. Contactez la direction du marché au 90 00 00 01.']);

        $this->post(route('panier.ajouter', $ama), ['articles' => [$riz->id => 1]]);
        $this->post(route('panier.commander'), ['client_nom' => 'X', 'client_telephone' => '96001122'])->assertSessionHasErrors('client_telephone');
        $this->assertSame(0, Commande::count());
    }

    public function test_le_client_annule_une_commande_de_son_panier(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001');
        $fati = $this->marchand('91000002');
        $this->post(route('panier.ajouter', $ama), ['articles' => [$this->marchandise($ama, 'Riz local', 400, null, 'bol', 'Céréales')->id => 1]]);
        $this->post(route('panier.ajouter', $fati), ['articles' => [$this->marchandise($fati, 'Oignon', 100)->id => 1]]);
        $this->post(route('panier.commander'), ['client_nom' => 'Kossi', 'client_telephone' => '92000001']);
        $panier = Panier::with('commandes')->firstOrFail();
        $commandeFati = $panier->commandes->firstWhere('marchand_id', $fati->id);

        $this->from(route('commande.suivi', $panier->code))
            ->post(route('commande.annuler', $commandeFati->code))
            ->assertRedirect(route('commande.suivi', $panier->code));

        $this->assertSame(StatutCommande::Annulee, $commandeFati->fresh()->statut);
        $this->assertSame(StatutCommande::Nouvelle, $panier->commandes->firstWhere('marchand_id', $ama->id)->fresh()->statut);
        $this->assertTrue(SmsEnvoi::where('evenement', 'commande_annulee')->where('telephone', '91000002')->exists());
        $this->post(route('commande.annuler', $panier->code))->assertNotFound();
    }

    public function test_le_panier_vide_propose_la_recherche_et_l_assistant(): void
    {
        $this->listes();
        $this->get(route('panier'))->assertOk()->assertSee('Votre panier est vide')->assertSee('Assistant budget');
        $this->post(route('panier.commander'), ['client_nom' => 'Kossi', 'client_telephone' => '92000001'])
            ->assertRedirect(route('panier'))->assertSessionHas('erreur');
    }
}
