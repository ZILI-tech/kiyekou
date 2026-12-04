<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Models\Marchand;
use App\Models\Marche;
use App\Models\Mouvement;
use App\Models\Paiement;
use App\Models\Panier;
use App\Models\Remboursement;
use App\Models\SmsEnvoi;
use App\Notifications\CommandePayee;
use App\Notifications\RemboursementAFaire;
use App\Services\Paiement\Demande;
use App\Services\Paiement\Passerelle;
use App\Services\Paiements;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Tests\CreeDesDonnees;
use Tests\TestCase;

/** Paiement Mixx by Yas et Flooz, reversements et remboursements (lot 3). */
class PaiementTest extends TestCase
{
    use CreeDesDonnees, RefreshDatabase;

    private function activer(float $commission = 0): void
    {
        Marche::courant()->update(['paiement_en_ligne' => true, 'commission_paiement' => $commission]);
    }

    /** Commande chez Ama : 2 bols de riz (800 F) et 1 sachet d'huile (150 F). */
    private function commande(): Commande
    {
        $ama = Marchand::whereHas('user', fn ($q) => $q->where('telephone', '91000001'))->first()
            ?? $this->marchand('91000001', ['nom_commercial' => 'Étal Ama']);
        $riz = $ama->marchandises()->where('designation', 'Riz local')->first() ?? $this->marchandise($ama, 'Riz local', 400, null, 'bol', 'Céréales');
        $huile = $ama->marchandises()->where('designation', 'Huile végétale')->first() ?? $this->marchandise($ama, 'Huile végétale', 150, null, 'sachet', 'Alimentaire (épicerie)');
        $this->post(route('commande.enregistrer', $ama), [
            'articles' => [$riz->id => 2, $huile->id => 1],
            'client_nom' => 'Yawo', 'client_telephone' => '93112233',
        ])->assertRedirect();

        return Commande::with('marchand.user')->latest('id')->firstOrFail();
    }

    private function payer(string $code, string $reseau = 'mixx', string $telephone = '93 11 22 33'): Paiement
    {
        $this->post(route('commande.payer', $code), ['reseau' => $reseau, 'telephone_paiement' => $telephone])->assertRedirect();

        return Paiement::latest('id')->firstOrFail();
    }

    public function test_paiement_ferme_tant_que_la_direction_ne_l_active_pas(): void
    {
        $this->listes();
        $commande = $this->commande();

        $this->get(route('commande.suivi', $commande->code))->assertOk()->assertDontSee('Payer maintenant');
        $this->post(route('commande.payer', $commande->code), ['reseau' => 'mixx', 'telephone_paiement' => '93112233'])->assertNotFound();

        // En simulation, jamais sur un serveur en production.
        $this->activer();
        $this->assertTrue(Paiements::disponible());
        $this->app['env'] = 'production';
        $this->assertFalse(Paiements::disponible());
    }

    public function test_paiement_simule_puis_remise_et_reversement(): void
    {
        $this->listes();
        $this->activer(commission: 2);
        $commande = $this->commande();

        // Le ticket propose de payer, sans montrer le numéro du client.
        $this->get(route('commande.suivi', $commande->code))->assertOk()
            ->assertSee($this->fr('Payer maintenant : '.fcfa(950)))->assertSee('Mode essai')->assertDontSee('93 11 22 33');

        $this->post(route('commande.payer', $commande->code), ['reseau' => 'orange', 'telephone_paiement' => '123'])
            ->assertSessionHasErrors(['reseau', 'telephone_paiement']);
        $paiement = $this->payer($commande->code);
        $this->assertSame([950, Paiement::EN_ATTENTE, 'simulation'], [$paiement->montant, $paiement->statut, $paiement->pilote]);
        $this->assertSame(950, (int) $paiement->commandes()->first()->pivot->montant);

        $this->get(route('paiement.attente', $paiement))->assertOk()
            ->assertSee('Validez le paiement sur votre téléphone')->assertSee('Simuler la validation');
        $this->get(route('paiement.etat', $paiement))->assertJson(['statut' => 'en_attente']);

        $this->post(route('paiement.simuler', $paiement), ['resultat' => 'reussi'])->assertRedirect(route('paiement.attente', $paiement));
        $this->post(route('paiement.simuler', $paiement), ['resultat' => 'reussi']);
        $commande->refresh();
        $this->assertTrue($commande->estPayee());
        $this->assertSame(950, $commande->montant_paye);
        $this->assertSame(1, $commande->marchand->user->notifications()->where('type', CommandePayee::class)->count());
        $this->assertSame(1, SmsEnvoi::where('evenement', 'paiement')->count(), 'Une seule confirmation, même confirmée deux fois.');
        $this->get(route('paiement.attente', $paiement))->assertSee($this->fr('Paiement reçu, merci !'));
        $this->get(route('commande.suivi', $commande->code))->assertSee($this->fr('Payée en ligne : '.fcfa(950)))->assertDontSee('Payer maintenant');

        // Chez le marchand : rien à encaisser, prix bloqués.
        $ama = $commande->marchand;
        $this->actingAs($ama->user);
        $this->get(route('marchand.commandes.show', ['commande' => $commande->code, 'scan' => 1]))->assertOk()
            ->assertSee('Ne demandez rien au client')->assertSee('Paiement d\'essai');
        $this->post(route('marchand.commandes.remettre', $commande->code))->assertRedirect()
            ->assertSessionHas('succes', 'Commande remise. Payée en ligne : la direction vous reversera '.fcfa(950).'.');

        // La vente s'inscrit au compte du marchand, 2 % de frais déduits.
        $this->assertSame(931, $ama->solde());
        $this->get(route('marchand.argent'))->assertOk()->assertSee(fcfa(931))->assertSee('payée en ligne');

        // La direction reverse, sans pouvoir dépasser ce qu'elle doit.
        $this->actingAs($this->compte(Role::Direction, '90000001'));
        $this->get(route('direction.reversements.index'))->assertOk()->assertSee('Étal Ama')->assertSee(fcfa(931));
        $this->post(route('direction.reversements.store'), ['marchand_id' => $ama->id, 'montant' => 1000, 'reseau' => 'mixx', 'telephone' => '91000001'])
            ->assertSessionHasErrors('montant');
        $this->post(route('direction.reversements.store'), ['marchand_id' => $ama->id, 'montant' => 931, 'reseau' => 'mixx', 'telephone' => '91 00 00 01', 'reference' => 'MX123'])
            ->assertSessionHas('succes');
        $this->assertSame(0, $ama->solde());
        $this->assertSame(1, SmsEnvoi::where('evenement', 'reversement')->where('telephone', '91000001')->count());
        $this->get(route('direction.paiements.index'))->assertOk()->assertSee(fcfa(950))->assertSee('Mode simulation');
        $this->assertStringContainsString($paiement->reference, $this->get(route('direction.paiements.export'))->streamedContent());
    }

    public function test_article_indisponible_annulation_et_expiration_sont_rembourses(): void
    {
        $this->listes();
        $this->activer();
        $commande = $this->commande();
        $paiement = $this->payer($commande->code);
        Paiements::confirmer($paiement, Paiement::REUSSI, 'OP-1');
        $commande->refresh();

        // Le marchand n'a plus d'huile : 150 F à rendre, prix des autres lignes inchangés.
        $this->actingAs($commande->marchand->user);
        $huile = $commande->lignes()->where('designation', 'Huile végétale')->first();
        $riz = $commande->lignes()->where('designation', 'Riz local')->first();
        $this->post(route('marchand.commandes.enregistrer', $commande->code), ['lignes' => [
            $huile->id => ['indisponible' => 1],
            $riz->id => ['prix_unitaire' => 1],
        ]])->assertRedirect();
        $remboursement = Remboursement::sole();
        $this->assertSame([150, 'indisponible', Remboursement::A_FAIRE], [$remboursement->montant, $remboursement->motif, $remboursement->statut]);
        $this->assertSame(800, $commande->fresh()->totalCalcule());

        // Puis le marchand annule : le reste (800 F) est rendu.
        $this->post(route('marchand.commandes.annuler', $commande->code), ['motif' => 'Rupture de stock'])->assertRedirect();
        $this->assertSame([150, 800], Remboursement::orderBy('id')->pluck('montant')->all());
        $this->assertSame(0, Mouvement::count(), 'Rien n\'est dû au marchand.');

        // La direction rembourse et prévient le client.
        $direction = $this->compte(Role::Direction, '90000001');
        $this->actingAs($direction)->get(route('direction.remboursements.index'))->assertOk()->assertSee('Commande annulée')->assertSee(fcfa(800));
        $this->post(route('direction.remboursements.effectuer', $remboursement), ['reference' => 'RB-9'])->assertSessionHas('succes');
        $this->assertTrue($remboursement->fresh()->estFait());
        $this->assertSame(1, SmsEnvoi::where('evenement', 'remboursement')->where('telephone', '93112233')->count());
        $this->post(route('direction.remboursements.effectuer', $remboursement))->assertSessionHas('erreur');
        $this->get(route('commande.suivi', $commande->code))->assertSee($this->fr('Remboursé : '.fcfa(150)));

        // Une commande payée puis jamais retirée expire : tout est rendu.
        $autre = $this->commande();
        Paiements::confirmer($this->payer($autre->code), Paiement::REUSSI);
        $this->travel(3)->days();
        $autre->fresh()->expirerSiDepassee();
        $this->assertSame(StatutCommande::Expiree, $autre->fresh()->statut);
        $this->assertSame(950, (int) Remboursement::where('commande_id', $autre->id)->where('motif', 'expiration')->sum('montant'));
    }

    public function test_panier_paye_en_une_fois_quand_tous_les_prix_sont_connus(): void
    {
        $this->listes();
        $this->activer();
        $this->compte(Role::Direction, '90000001');
        $ama = $this->marchand('91000001', ['nom_commercial' => 'Étal Ama']);
        $fati = $this->marchand('91000002', ['nom_commercial' => 'Chez Fati']);
        $riz = $this->marchandise($ama, 'Riz local', 400, null, 'bol', 'Céréales');
        $tomate = $this->marchandise($fati, 'Tomate fraîche', 200);
        $this->post(route('panier.ajouter', $ama), ['articles' => [$riz->id => 1]]);
        $this->post(route('panier.ajouter', $fati), ['articles' => [$tomate->id => 1], 'libres' => [['designation' => 'Gboma', 'quantite' => 1]]]);
        $this->post(route('panier.commander'), ['client_nom' => 'Kossi', 'client_telephone' => '92000001'])->assertRedirect();
        $panier = Panier::with('commandes')->sole();
        $commandeFati = $panier->commandes->firstWhere('marchand_id', $fati->id);

        // Fati n'a pas encore fixé le prix du gboma : on ne peut pas encore payer.
        $this->get(route('commande.suivi', $panier->code))->assertOk()->assertDontSee('Payer maintenant')
            ->assertSee('Vous pourrez payer en ligne quand Chez Fati aura fixé le prix de votre liste libre.');
        $gboma = $commandeFati->lignes()->where('designation', 'Gboma')->first();
        $this->actingAs($fati->user)->post(route('marchand.commandes.enregistrer', $commandeFati->code), ['lignes' => [$gboma->id => ['prix_unitaire' => 300]]]);
        auth()->logout();

        $this->get(route('commande.suivi', $panier->code))->assertSee($this->fr('Payer maintenant : '.fcfa(900)));
        $this->get(route('commande.suivi', $commandeFati->code))->assertSee('payer tout votre panier en une fois', false);
        $paiement = $this->payer($panier->code, 'flooz', '96112233');
        $this->assertSame([900, $panier->id], [$paiement->montant, $paiement->panier_id]);

        // Pendant que le client valide, Ama annule sa commande : sa part lui revient.
        $commandeAma = $panier->commandes->firstWhere('marchand_id', $ama->id);
        $commandeAma->update(['statut' => StatutCommande::Annulee, 'annulee_le' => now()]);
        Paiements::confirmer($paiement, Paiement::REUSSI);

        $this->assertTrue($commandeFati->fresh()->estPayee());
        $this->assertSame(500, $commandeFati->fresh()->montant_paye);
        $this->assertFalse($commandeAma->fresh()->estPayee());
        $this->assertSame([400, 'deja_fermee'], [Remboursement::sole()->montant, Remboursement::sole()->motif]);
        $this->assertDatabaseHas('notifications', ['type' => RemboursementAFaire::class]);
    }

    public function test_paiement_non_valide_a_temps_et_pilote_branche(): void
    {
        $this->listes();
        $this->activer();
        $commande = $this->commande();
        $paiement = $this->payer($commande->code);

        $this->travel(20)->minutes();
        Artisan::call('kiyekou:verifier-paiements');
        $this->assertSame(Paiement::EXPIRE, $paiement->fresh()->statut);
        $this->get(route('paiement.attente', $paiement))->assertSee('Paiement non validé à temps');
        $this->assertFalse($commande->fresh()->estPayee());
        $this->post(route('paiement.simuler', $paiement), ['resultat' => 'reussi']);
        $this->assertFalse($commande->fresh()->estPayee(), 'Un paiement abandonné ne se confirme plus.');

        // Un vrai pilote : demande, puis avis de l'agrégateur sur l'adresse de notification.
        $this->app->bind('paiement.passerelle.essai', fn () => new class implements Passerelle
        {
            public function demarrer(Paiement $paiement): Demande
            {
                return new Demande(redirection: 'https://agregateur.example/payer/'.$paiement->reference, referenceOperateur: 'TX-'.$paiement->id);
            }

            public function verifier(Paiement $paiement): ?string
            {
                return null;
            }

            public function notification(Request $request): ?array
            {
                return $request->input('cle') === 'secret' ? ['reference' => $request->input('ref'), 'statut' => Paiement::REUSSI, 'reference_operateur' => 'TX-OK'] : null;
            }
        });
        config(['kiyekou.paiement.pilote' => 'essai']);

        $this->post(route('commande.payer', $commande->code), ['reseau' => 'mixx', 'telephone_paiement' => '93112233'])
            ->assertRedirect('https://agregateur.example/payer/'.Paiement::latest('id')->value('reference'));
        $nouveau = Paiement::latest('id')->first();
        $this->assertSame('TX-'.$nouveau->id, $nouveau->reference_operateur);

        $this->post(route('paiement.notification', 'essai'), ['ref' => $nouveau->reference, 'cle' => 'faux'])->assertStatus(400);
        $this->post(route('paiement.notification', 'simulation'), ['ref' => $nouveau->reference])->assertNotFound();
        $this->post(route('paiement.notification', 'essai'), ['ref' => $nouveau->reference, 'cle' => 'secret'])->assertOk();
        $this->assertSame(['reussi', 'TX-OK'], [$nouveau->fresh()->statut, $nouveau->fresh()->reference_operateur]);
        $this->assertTrue($commande->fresh()->estPayee());
        $this->post(route('paiement.simuler', $nouveau), ['resultat' => 'reussi'])->assertNotFound();
    }
}
