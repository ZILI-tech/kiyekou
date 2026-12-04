<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Models\Livraison;
use App\Models\Marche;
use App\Models\Panier;
use App\Models\QuartierLivraison;
use App\Models\SmsEnvoi;
use App\Models\User;
use App\Notifications\LivraisonAPrendre;
use App\Notifications\LivraisonAttribuee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreeDesDonnees;
use Tests\TestCase;

/** Livraison à domicile : quartiers, livreurs, remise au livreur puis au client (lot 3). */
class LivraisonTest extends TestCase
{
    use CreeDesDonnees, RefreshDatabase;

    public function test_parcours_complet_d_une_livraison_de_panier(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001', ['nom_commercial' => 'Étal Ama']);
        $fati = $this->marchand('91000002', ['nom_commercial' => 'Chez Fati']);
        $riz = $this->marchandise($ama, 'Riz local', 400, null, 'bol', 'Céréales');
        $tomate = $this->marchandise($fati, 'Tomate fraîche', 200);

        // Sans quartiers ni activation, pas de livraison.
        $this->get(route('commande.creer', $ama))->assertOk()->assertDontSee('Livraison à domicile');
        $this->post(route('commande.enregistrer', $ama), ['articles' => [$riz->id => 1], 'client_nom' => 'Kossi', 'client_telephone' => '92000001', 'mode_retrait' => 'livraison'])
            ->assertSessionHasErrors('mode_retrait');

        // La direction ouvre la livraison : quartier, activation, compte livreur.
        $direction = $this->compte(Role::Direction, '90000001');
        $this->actingAs($direction);
        $this->post(route('direction.listes.store', 'quartiers'), ['nom' => 'Kpangalam', 'frais' => 500])->assertRedirect();
        $quartier = QuartierLivraison::sole();
        Marche::courant()->update(['livraison_active' => true]);
        $this->post(route('direction.comptes.store'), ['role' => 'livreur', 'nom' => 'ALI', 'prenoms' => 'Moussa', 'telephone' => '97001122'])->assertRedirect();
        $livreur = User::where('telephone', '97001122')->sole();
        $this->assertSame(Role::Livreur, $livreur->role);
        $autreLivreur = $this->compte(Role::Livreur, '97003344');
        auth()->logout();

        // Le client commande chez deux marchands, livré à Kpangalam.
        $this->get(route('commande.creer', $ama))->assertSee('Livraison à domicile')->assertSee('Kpangalam');
        $this->post(route('panier.ajouter', $ama), ['articles' => [$riz->id => 2]]);
        $this->post(route('panier.ajouter', $fati), ['articles' => [$tomate->id => 1]]);
        $this->post(route('panier.commander'), ['client_nom' => 'Kossi', 'client_telephone' => '92000001', 'mode_retrait' => 'livraison'])
            ->assertSessionHasErrors(['quartier_livraison_id', 'adresse_livraison']);
        $this->post(route('panier.commander'), [
            'client_nom' => 'Kossi', 'client_telephone' => '92000001', 'mode_retrait' => 'livraison',
            'quartier_livraison_id' => $quartier->id, 'adresse_livraison' => 'Derrière la pharmacie, portail bleu',
        ])->assertRedirect();

        $panier = Panier::with('commandes')->sole();
        $livraison = Livraison::sole();
        $this->assertSame([Livraison::A_PRENDRE, 500, 2], [$livraison->statut, $livraison->frais, $livraison->commandes()->count()]);
        $this->assertSame(2, $livreur->notifications()->where('type', LivraisonAPrendre::class)->count() + $autreLivreur->notifications()->where('type', LivraisonAPrendre::class)->count());

        // Le ticket montre le code de remise sur ce téléphone seulement.
        $this->get(route('commande.suivi', $panier->code))->assertOk()->assertSee('Livraison à domicile')
            ->assertSee($livraison->code_remise)->assertSee($this->fr('À payer au livreur : '.fcfa(1500)));
        $this->flushSession();
        $this->get(route('commande.suivi', $panier->code))->assertOk()->assertDontSee('Code de remise</p>', false)->assertSee('arrive par SMS');

        // Avant qu'un livreur la prenne, le marchand garde la commande.
        $commandeAma = $panier->commandes->firstWhere('marchand_id', $ama->id);
        $commandeFati = $panier->commandes->firstWhere('marchand_id', $fati->id);
        $this->actingAs($ama->user)->post(route('marchand.commandes.remettre', $commandeAma->code))->assertSessionHas('erreur');

        // Le livreur la prend ; un second ne peut plus.
        $this->actingAs($livreur)->get(route('livreur.index'))->assertOk()->assertSee('Kpangalam')->assertSee('Prendre cette livraison');
        $this->post(route('livreur.prendre', $livraison))->assertRedirect(route('livreur.show', $livraison));
        $this->actingAs($autreLivreur)->post(route('livreur.prendre', $livraison))->assertSessionHas('erreur');
        $this->get(route('livreur.show', $livraison))->assertNotFound();
        $this->assertSame(1, $ama->user->notifications()->where('type', LivraisonAttribuee::class)->count());

        $this->actingAs($livreur)->get(route('livreur.show', $livraison))->assertOk()
            ->assertSee('Étal Ama')->assertSee($this->fr('À payer au marchand : '.fcfa(800)))->assertSee('<svg', false);

        // Ama remet sa commande au livreur ; Fati annule la sienne : la livraison part chez le client.
        $this->actingAs($ama->user)->post(route('marchand.commandes.prete', $commandeAma->code))->assertSessionHas('succes');
        $this->get(route('marchand.commandes.show', $commandeAma->code))->assertSee('Remettre au livreur')->assertSee($livreur->nom_complet);
        $this->post(route('marchand.commandes.remettre', $commandeAma->code))->assertSessionHas('succes');
        $this->assertSame(Livraison::ATTRIBUEE, $livraison->fresh()->statut);
        $this->actingAs($livreur)->post(route('livreur.liberer', $livraison))->assertSessionHas('erreur');
        $this->actingAs($fati->user)->post(route('marchand.commandes.annuler', $commandeFati->code), ['motif' => 'Plus de tomates'])->assertRedirect();
        $this->assertSame(Livraison::EN_ROUTE, $livraison->fresh()->statut);
        $sms = SmsEnvoi::where('evenement', 'livraison')->sole();
        $this->assertStringContainsString($livraison->code_remise, $sms->message);
        $this->assertSame('92000001', $sms->telephone);

        // Remise au client avec son code, que le livreur ne peut pas lire sur le ticket.
        $this->actingAs($livreur)->get(route('commande.suivi', $panier->code))->assertOk()->assertDontSee('Code de remise</p>', false);
        $this->get(route('livreur.show', $livraison))->assertSee($this->fr('Encaissez '.fcfa(1300).', remettez'), false);
        $this->post(route('livreur.livrer', $livraison), ['code_remise' => '99999'])->assertSessionHasErrors('code_remise');
        $this->post(route('livreur.livrer', $livraison), ['code_remise' => $livraison->code_remise])->assertRedirect(route('livreur.index'));
        $this->assertSame(Livraison::LIVREE, $livraison->fresh()->statut);
        auth()->logout();
        $this->get(route('commande.suivi', $panier->code))->assertSee('Livrée le');
        $this->get(route('commande.suivi', $commandeAma->code))->assertOk()->assertSee('Livrée');
    }

    public function test_direction_confie_et_annule(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001');
        $riz = $this->marchandise($ama, 'Riz local', 400, null, 'bol', 'Céréales');
        $quartier = QuartierLivraison::create(['marche_id' => Marche::courant()->id, 'nom' => 'Komah', 'frais' => 300]);
        Marche::courant()->update(['livraison_active' => true]);
        $livreur = $this->compte(Role::Livreur, '97001122');

        $this->post(route('commande.enregistrer', $ama), [
            'articles' => [$riz->id => 1], 'client_nom' => 'Kossi', 'client_telephone' => '92000001',
            'mode_retrait' => 'livraison', 'quartier_livraison_id' => $quartier->id, 'adresse_livraison' => 'Grand marché',
        ])->assertRedirect();
        $commande = Commande::sole();
        $livraison = Livraison::sole();
        $this->assertSame($livraison->id, $commande->livraison_id);

        $this->actingAs($this->compte(Role::Direction, '90000001'));
        $this->get(route('direction.livraisons.index'))->assertOk()->assertSee('Komah')->assertSee('Sans livreur');
        $this->post(route('direction.livraisons.attribuer', $livraison), ['livreur_id' => $livreur->id])->assertSessionHas('succes');
        $this->assertSame([Livraison::ATTRIBUEE, $livreur->id], [$livraison->fresh()->statut, $livraison->fresh()->livreur_id]);

        $this->post(route('direction.livraisons.annuler', $livraison), ['motif' => 'Pluie'])->assertSessionHas('succes');
        $this->assertSame(Livraison::ANNULEE, $livraison->fresh()->statut);
        $this->assertNull($commande->fresh()->livraison_id, 'La commande redevient un retrait au marché.');
        $this->assertStringContainsString('Pluie', SmsEnvoi::where('evenement', 'livraison')->sole()->message);
        $this->assertSame(StatutCommande::Nouvelle, $commande->fresh()->statut);
    }
}
