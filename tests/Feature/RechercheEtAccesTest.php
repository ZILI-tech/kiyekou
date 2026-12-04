<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use App\Support\CodeCommande;
use App\Support\Telephone;
use App\Support\Texte;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreeDesDonnees;
use Tests\TestCase;

class RechercheEtAccesTest extends TestCase
{
    use CreeDesDonnees, RefreshDatabase;

    public function test_la_normalisation_ignore_accents_majuscules_et_pluriels(): void
    {
        $this->assertSame('epice piment animal', Texte::normaliser('Épices PIMENTS animaux'));
        $this->assertSame(['tomate', 'cerise'], Texte::mots('des Tomates cerises'));
        $this->assertSame('90123456', Telephone::normaliser('+228 90 12 34 56'));
        $this->assertSame('90123456', Telephone::normaliser('00228-90-12-34-56'));
        $this->assertSame('KYK-AB23CD', CodeCommande::extraire('https://kiyekou.test/c/kyk-ab23cd'));
        $this->assertSame('KYK-AB23CD', CodeCommande::extraire('ab23cd'));
        $this->assertNull(CodeCommande::extraire('bonjour'));
        $this->assertSame("2\u{00A0}000\u{00A0}F", fcfa(2000));
        $this->assertSame('2 bols', qte_unite(2, 'bol'));
        $this->assertSame('1,5 kilogramme', qte_unite(1.5, 'kilogramme'));
        $this->assertSame('3 tas', qte_unite(3, 'tas'));
        $this->assertSame('2 sacs de 25 kg', qte_unite(2, 'sac de 25 kg'));
    }

    public function test_la_recherche_trouve_les_offres_triees_par_prix(): void
    {
        $this->listes();
        $fati = $this->marchand('91000002', ['nom_commercial' => 'Chez Fati']);
        $yawa = $this->marchand('91000003', ['nom_commercial' => 'Chez Yawa']);
        $this->marchandise($fati, 'Tomate fraîche', 250);
        $this->marchandise($yawa, 'Tomates cerises', 200);

        $reponse = $this->get(route('recherche', ['q' => 'TOMATES']));
        $reponse->assertOk()->assertSeeInOrder(['Tomates cerises', 'Tomate fraîche']);
        $reponse->assertSee('2 offres trouvées');
    }

    public function test_les_espaces_sont_reserves_a_leur_role(): void
    {
        $this->listes();
        $client = $this->compte(Role::Client, '92000001');
        $marchand = $this->marchand('91000001');

        $this->actingAs($client)->get(route('marchand.tableau'))->assertForbidden();
        $this->actingAs($client)->get(route('direction.tableau'))->assertForbidden();
        $this->actingAs($marchand->user)->get(route('direction.marchands.index'))->assertForbidden();
        $this->actingAs($marchand->user)->get(route('agent.marchands.create'))->assertForbidden();

        auth()->logout();
        $this->get(route('marchand.tableau'))->assertRedirect(route('connexion'));
    }

    public function test_la_connexion_par_telephone_et_les_tentatives_limitees(): void
    {
        $this->listes();
        $this->compte(Role::Direction, '90000001', '654321');

        $this->post(route('connexion.envoyer'), ['telephone' => '90 00 00 01', 'password' => '654321'])
            ->assertRedirect(route('direction.tableau'));
        auth()->logout();

        foreach (range(1, 5) as $i) {
            $this->post(route('connexion.envoyer'), ['telephone' => '90000001', 'password' => 'mauvais']);
        }
        $this->post(route('connexion.envoyer'), ['telephone' => '90000001', 'password' => '654321'])
            ->assertSessionHasErrors('telephone');
        $this->assertGuest();
    }

    public function test_la_commande_cree_le_premier_compte_de_la_direction(): void
    {
        $this->artisan('kiyekou:creer-direction')
            ->expectsQuestion('Nom', 'BAWA')
            ->expectsQuestion('Prénoms', 'Rachida')
            ->expectsQuestion('Téléphone (8 chiffres)', '+228 90 11 22 33')
            ->expectsQuestion('Code secret (6 caractères au moins)', 'secret12')
            ->assertSuccessful();

        $this->assertTrue(User::where('telephone', '90112233')->where('role', Role::Direction)->exists());
        $this->post(route('connexion.envoyer'), ['telephone' => '90112233', 'password' => 'secret12'])
            ->assertRedirect(route('direction.tableau'));
    }
}
