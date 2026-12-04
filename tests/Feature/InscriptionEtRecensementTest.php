<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutMarchand;
use App\Models\Marchand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreeDesDonnees;
use Tests\TestCase;

/** INS-01 à INS-07, RG-02 et RG-03. */
class InscriptionEtRecensementTest extends TestCase
{
    use CreeDesDonnees, RefreshDatabase;

    public function test_l_auto_inscription_attend_la_validation_de_la_direction(): void
    {
        $this->listes();
        $direction = $this->compte(Role::Direction, '90000001');

        $this->post(route('inscription.marchand.envoyer'), $this->ficheValide([
            'code' => '482913', 'code_confirmation' => '482913', 'cgu' => '1',
        ]))->assertRedirect(route('marchand.tableau'));

        $marchand = Marchand::firstOrFail();
        $this->assertSame(StatutMarchand::EnAttente, $marchand->statut);
        $this->assertSame('97112233', $marchand->user->telephone);
        $this->assertAuthenticatedAs($marchand->user);
        $this->assertSame(1, $direction->notifications()->count());

        // Invisible des clients tant que la fiche n'est pas validée.
        auth()->logout();
        $this->get(route('vitrine', $marchand))->assertNotFound();
        $this->get(route('recherche', ['q' => 'gboma']))->assertDontSee('Akouvi légumes');

        $this->actingAs($direction)->post(route('direction.marchands.valider', $marchand))->assertSessionHas('succes');
        $this->assertSame(StatutMarchand::Actif, $marchand->fresh()->statut);

        auth()->logout();
        $this->get(route('vitrine', $marchand))->assertOk()->assertSee('Akouvi légumes');
        // « Je vends aussi » : le marchand apparaît parmi ceux qui peuvent en avoir.
        $this->get(route('recherche', ['q' => 'gboma']))->assertSee('Akouvi légumes');
    }

    public function test_l_emplacement_et_le_repere_sont_obligatoires(): void
    {
        $this->listes();
        $donnees = $this->ficheValide(['code' => '482913', 'code_confirmation' => '482913', 'cgu' => '1']);
        unset($donnees['latitude'], $donnees['longitude'], $donnees['allee']);

        $this->post(route('inscription.marchand.envoyer'), $donnees)->assertSessionHasErrors(['latitude', 'longitude']);

        $donnees['latitude'] = '8.98';
        $donnees['longitude'] = '1.13';
        $this->post(route('inscription.marchand.envoyer'), $donnees)->assertSessionHasErrors('repere');
        $this->assertSame(0, Marchand::count());
    }

    public function test_l_agent_inscrit_un_marchand_actif_et_lui_remet_un_code(): void
    {
        $this->listes();
        $agent = $this->compte(Role::Agent, '90000002');

        $reponse = $this->actingAs($agent)->post(route('agent.marchands.store'), $this->ficheValide());
        $marchand = Marchand::firstOrFail();
        $reponse->assertRedirect(route('agent.identifiants', $marchand));
        $code = session('code_secret');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertSame(StatutMarchand::Actif, $marchand->statut);
        $this->assertSame($agent->id, $marchand->inscrit_par);

        $this->get(route('agent.identifiants', $marchand))->assertOk()->assertSee($code);

        // Sans nom d'étal, la vitrine porte le nom de la personne.
        $this->post(route('agent.marchands.store'), $this->ficheValide(['nom_commercial' => '', 'telephone' => '97000001', 'prenoms' => 'mariama', 'nom' => 'Tchala']));
        $this->assertSame('Mariama TCHALA', Marchand::latest('id')->first()->nom_commercial);

        // Le marchand se connecte avec son numéro et ce code.
        auth()->logout();
        $this->post(route('connexion.envoyer'), ['telephone' => '97 11 22 33', 'password' => $code])
            ->assertRedirect(route('marchand.tableau'));
    }

    public function test_un_changement_d_emplacement_repasse_en_validation(): void
    {
        $this->listes();
        $this->compte(Role::Direction, '90000001');
        $marchand = $this->marchand('91000009');

        $this->actingAs($marchand->user)->put(route('marchand.fiche.update'), $this->ficheValide([
            'telephone' => '91000009', 'latitude' => '8.9900', 'longitude' => '1.1400',
        ]))->assertRedirect(route('marchand.fiche'));

        $marchand->refresh();
        $this->assertTrue($marchand->emplacement_a_valider);
        $this->assertSame(StatutMarchand::Actif, $marchand->statut, 'Le marchand reste visible pendant la vérification.');
        $this->assertSame(1, User::where('role', 'direction')->first()->notifications()->count());
    }
}
