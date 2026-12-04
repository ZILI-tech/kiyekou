<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Commande;
use App\Models\Journal;
use App\Models\Marchand;
use App\Models\Marche;
use App\Models\NumeroBloque;
use App\Models\Plat;
use App\Models\Signalement;
use App\Models\Synonyme;
use App\Models\User;
use App\Support\Typographie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreeDesDonnees;
use Tests\TestCase;

/** Espace direction du lot 2 : DIR-10, DIR-11, INS-08 et paramètres. */
class DirectionLot2Test extends TestCase
{
    use CreeDesDonnees, RefreshDatabase;

    public function test_fiches_plats_ajout_essai_modification_retrait(): void
    {
        $this->listes();
        $this->actingAs($this->compte(Role::Direction, '90000001'));
        $ama = $this->marchand('91000001');
        $this->marchandise($ama, 'Maïs blanc', 300, null, 'bol', 'Céréales');

        $this->post(route('direction.plats.store'), [
            'nom' => 'Bouillie de maïs',
            'pictogramme' => '🥣',
            'mots_cles' => 'bouillie, koko',
            'ingredients' => [
                ['libelle' => 'Maïs', 'mot_cle' => 'maïs', 'essentiel' => 1, 'part' => 80, 'quantite_min' => 1],
                ['libelle' => 'Sucre', 'mot_cle' => 'sucre', 'part' => 20, 'quantite_min' => 1],
            ],
        ])->assertRedirect();

        $plat = Plat::where('nom', 'Bouillie de maïs')->firstOrFail();
        $this->assertSame('bouillie-de-mais', $plat->slug);
        $this->assertSame(['Maïs', 'Sucre'], $plat->ingredients->pluck('libelle')->all());
        $this->assertFalse($plat->ingredients[1]->essentiel);

        // Essai aux prix du jour : 3 bols de maïs pour 1 000 F, le sucre est introuvable.
        $this->get(route('direction.plats.edit', ['plat' => $plat, 'budget' => 1000]))->assertOk()
            ->assertSee('Essai aux prix du jour')->assertSee('3 bols')->assertSee('Introuvables');
        $this->get(route('direction.plats.index'))->assertOk()->assertSee('Bouillie de maïs')->assertSee('sucre (facultatif)');
        $this->get(route('assistant', ['budget' => 1000, 'q' => 'koko']))->assertOk()->assertSee('Bouillie de maïs avec');

        $this->put(route('direction.plats.update', $plat), [
            'nom' => 'Bouillie de maïs sucrée',
            'ingredients' => [['libelle' => 'Maïs', 'mot_cle' => 'maïs', 'essentiel' => 1, 'part' => 100, 'quantite_min' => 2]],
        ])->assertRedirect();
        $plat = $plat->fresh();
        $this->assertSame('bouillie-de-mais-sucree', $plat->slug, 'Le lien suit le nouveau nom.');
        $this->assertEquals(2, $plat->ingredients->first()->quantite_min);
        $this->assertCount(1, $plat->ingredients);

        $this->post(route('direction.plats.basculer', $plat));
        $this->assertFalse($plat->fresh()->actif);
        $this->get(route('assistant'))->assertDontSee('value="bouillie-de-mais-sucree"', false);

        $this->delete(route('direction.plats.destroy', $plat))->assertRedirect(route('direction.plats.index'));
        $this->assertNull(Plat::find($plat->id));
        $this->assertTrue(Journal::where('action', 'plat')->count() >= 3);
    }

    public function test_une_fiche_sans_ingredient_est_refusee(): void
    {
        $this->listes();
        $this->actingAs($this->compte(Role::Direction, '90000001'));
        $this->post(route('direction.plats.store'), ['nom' => 'Vide'])->assertSessionHasErrors('ingredients');
    }

    public function test_dictionnaire_de_synonymes(): void
    {
        $this->listes();
        $this->actingAs($this->compte(Role::Direction, '90000001'));
        $this->marchandise($this->marchand('91000001'), 'Feuilles de jute', 100, null, 'botte', 'Fruits et légumes');

        $this->post(route('direction.synonymes.store'), ['terme' => 'Adémè', 'equivalent' => 'feuilles de jute'])->assertSessionHas('succes');
        $synonyme = Synonyme::where('terme', 'Adémè')->firstOrFail();
        $this->assertSame('ademe', $synonyme->terme_normalise);

        $this->get(route('direction.synonymes.index', ['essai' => 'ademe']))->assertOk()->assertSee('Feuilles de jute');
        $this->get(route('recherche', ['q' => 'adémè']))->assertOk()->assertSee('Feuilles de jute');

        $this->post(route('direction.synonymes.store'), ['terme' => 'riz', 'equivalent' => 'riz'])->assertSessionHasErrors('terme');
        $this->put(route('direction.synonymes.update', $synonyme), ['terme' => 'ademe', 'equivalent' => 'jute'])->assertSessionHas('succes');
        $this->delete(route('direction.synonymes.destroy', $synonyme))->assertSessionHas('succes');
        $this->assertNull(Synonyme::find($synonyme->id));
    }

    public function test_signalement_traite_par_blocage_puis_deblocage(): void
    {
        $this->listes();
        $this->actingAs($this->compte(Role::Direction, '90000001'));
        $fati = $this->marchand('91000002');
        $oignon = $this->marchandise($fati, 'Oignon', 100);
        $signalement = Signalement::create(['marchand_id' => $fati->id, 'telephone' => '93334455', 'motif' => 'absent', 'statut' => Signalement::OUVERT]);

        $this->get(route('direction.signalements.index'))->assertOk()->assertSee('93 33 44 55')->assertSee("N'est jamais venu retirer");
        $this->get(route('direction.tableau'))->assertOk()->assertSee('1 signalement de client à traiter');

        $this->post(route('direction.signalements.bloquer', $signalement), ['motif' => 'Ne vient jamais'])->assertSessionHas('succes');
        $this->assertSame(Signalement::BLOQUE, $signalement->fresh()->statut);
        $this->assertTrue(NumeroBloque::estBloque('93334455'));
        $this->assertTrue(Journal::where('action', 'blocage')->exists());

        auth()->logout();
        $this->post(route('commande.enregistrer', $fati), ['articles' => [$oignon->id => 1], 'client_nom' => 'Komi', 'client_telephone' => '93334455'])
            ->assertSessionHasErrors('client_telephone');

        $this->actingAs(User::where('role', 'direction')->first());
        $this->delete(route('direction.numeros.debloquer', NumeroBloque::firstOrFail()))->assertSessionHas('succes');
        auth()->logout();
        $this->post(route('commande.enregistrer', $fati), ['articles' => [$oignon->id => 1], 'client_nom' => 'Komi', 'client_telephone' => '93334455'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Commande::count());
    }

    public function test_classer_sans_suite_et_blocage_direct(): void
    {
        $this->listes();
        $this->actingAs($this->compte(Role::Direction, '90000001'));
        $signalement = Signalement::create(['marchand_id' => $this->marchand('91000002')->id, 'telephone' => '93000000', 'motif' => 'autre', 'statut' => Signalement::OUVERT]);

        $this->post(route('direction.signalements.classer', $signalement), ['decision' => 'Client venu le lendemain']);
        $this->assertSame(Signalement::CLASSE, $signalement->fresh()->statut);
        $this->get(route('direction.signalements.index'))->assertSee(Typographie::texte('Classé sans suite : Client venu le lendemain'));

        $this->post(route('direction.numeros.bloquer'), ['telephone' => '+228 96 00 11 22', 'motif' => 'Fausses commandes'])->assertSessionHas('succes');
        $this->assertTrue(NumeroBloque::estBloque('96001122'));
        $this->post(route('direction.numeros.bloquer'), ['telephone' => '96001122', 'motif' => 'Encore'])->assertSessionHasErrors('telephone');
    }

    public function test_doublon_signale_a_l_agent_puis_confirme(): void
    {
        $this->listes();
        $existant = $this->marchand('91000005', ['nom_commercial' => 'Akouvi légumes']);
        $this->actingAs($this->compte(Role::Agent, '90000002'));

        $this->post(route('agent.marchands.store'), $this->ficheValide())->assertRedirect()->assertSessionHas('doublons');
        $this->assertSame(1, Marchand::count(), 'Rien n\'est enregistré avant la vérification.');
        $this->assertSame($existant->id, session('doublons')[0]['id']);

        $this->get(route('agent.marchands.create'))->assertOk()->assertSee('peut-être déjà inscrit');
        $this->post(route('agent.marchands.store'), $this->ficheValide(['doublon_verifie' => '1']))->assertSessionHas('code_secret');
        $this->assertSame(2, Marchand::count());
    }

    public function test_doublon_signale_dans_la_file_de_validation(): void
    {
        $this->listes();
        $this->marchand('91000005', ['nom_commercial' => 'Akouvi légume']);
        $this->post(route('inscription.marchand.envoyer'), $this->ficheValide(['code' => '482913', 'code_confirmation' => '482913', 'cgu' => '1']));
        auth()->logout();

        $this->actingAs($this->compte(Role::Direction, '90000001'))->get(route('direction.validations'))->assertOk()
            ->assertSee('Doublon possible')->assertSee('Akouvi légume');
    }

    public function test_parametres_du_lot_2(): void
    {
        $this->listes();
        $this->actingAs($this->compte(Role::Direction, '90000001'));
        $marche = Marche::courant();

        $this->get(route('direction.parametres'))->assertOk()->assertSee(Typographie::texte('Prix « à confirmer » après'), false)->assertSee('Envoyer un SMS pour');
        $this->put(route('direction.parametres.update'), [
            'nom' => $marche->nom, 'latitude' => $marche->latitude, 'longitude' => $marche->longitude, 'zoom' => 17,
            'delai_expiration_heures' => 24, 'max_commandes_ouvertes' => 2, 'delai_prix_jours' => 7, 'alerte_expiration_heures' => 3,
            'sms_evenements' => ['commande_prete', 'identifiants'],
        ])->assertSessionHas('succes');

        $marche->refresh();
        $this->assertSame(7, $marche->delai_prix_jours);
        $this->assertSame(3, $marche->alerte_expiration_heures);
        $this->assertTrue($marche->smsPour('commande_prete'));
        $this->assertFalse($marche->smsPour('nouvelle_commande'));
    }
}
