<?php

namespace Tests\Feature;

use App\Enums\StatutMarchand;
use App\Models\Panier;
use App\Models\Plat;
use App\Services\AssistantBudget;
use App\Support\Typographie;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreeDesDonnees;
use Tests\TestCase;

/** Section 9 du cahier des charges : BUD-01 à BUD-07, RG-17. */
class AssistantBudgetTest extends TestCase
{
    use CreeDesDonnees, RefreshDatabase;

    /** Les marchandises du riz sauce tomate, sans poisson fumé, chez trois marchands. */
    private function marcheDuRiz(): array
    {
        $this->listes();
        $ama = $this->marchand('91000001', ['nom_commercial' => 'Étal Ama']);
        $abla = $this->marchand('91000003', ['nom_commercial' => 'Boutique Abla']);
        $fati = $this->marchand('91000002', ['nom_commercial' => 'Chez Fati']);
        $this->marchandise($ama, 'Riz local', 400, null, 'bol', 'Céréales');
        $this->marchandise($abla, 'Huile végétale', 150, 20, 'sachet', 'Alimentaire (épicerie)');
        $this->marchandise($abla, 'Concentré de tomate', 100, 20, 'sachet', 'Alimentaire (épicerie)');
        $this->marchandise($abla, "Cube d'assaisonnement", 25, 100, 'pièce', 'Alimentaire (épicerie)');
        $this->marchandise($abla, 'Sel fin', 25, 50, 'sachet', 'Alimentaire (épicerie)');
        $this->marchandise($fati, 'Oignon', 100);
        $this->marchandise($fati, 'Piment frais', 50);

        return [$ama, $abla, $fati];
    }

    private function riz(): Plat
    {
        return Plat::where('nom', 'Riz sauce tomate')->firstOrFail();
    }

    public function test_parcours_4_mille_francs_pour_un_riz_sauce_tomate(): void
    {
        $this->seed(DatabaseSeeder::class);
        $plat = $this->riz();

        // L'exemple de la section 9 : 975 F chez quatre vendeurs, reste 25 F.
        $proposition = AssistantBudget::pourPlat($plat, 1000);
        $this->assertTrue($proposition->suffisant);
        $this->assertSame(975, $proposition->total());
        $this->assertSame(25, $proposition->reste());
        $this->assertSame(4, $proposition->nombreMarchands());

        $this->get(route('assistant', ['budget' => 1000, 'plat' => $plat->slug]))
            ->assertOk()->assertSee('Commander ce panier')->assertSee('Poisson fumé');

        // Afi retire le poisson fumé : 875 F, puis commande en un geste.
        $articles = collect($proposition->retenues())
            ->reject(fn ($ligne) => $ligne->libelle === 'Poisson fumé')
            ->mapWithKeys(fn ($ligne) => [$ligne->choix->id => $ligne->quantite])
            ->all();
        $this->post(route('assistant.commander'), ['articles' => $articles, 'budget' => 1000, 'plat_id' => $plat->id])
            ->assertRedirect(route('panier'));
        $this->get(route('panier'))->assertOk()->assertSee('chez 3 marchands')->assertSee('assistant budget');

        $this->post(route('panier.commander'), ['client_nom' => 'Afi', 'client_telephone' => '+228 93 00 11 22'])->assertRedirect();

        // Trois commandes partent, une par vendeur ; Afi garde un seul QR code.
        $panier = Panier::where('client_telephone', '93001122')->firstOrFail();
        $this->assertSame(3, $panier->commandes()->count());
        $this->assertSame(875, $panier->total_estime);
        $this->assertSame(Panier::ASSISTANT, $panier->origine);
        $this->assertSame(1000, $panier->budget);
        $this->assertSame($plat->id, $panier->plat_id);
        $this->get(route('commande.suivi', $panier->code))->assertOk()->assertSee($panier->code)->assertSee('<svg', false);
    }

    public function test_le_total_ne_depasse_jamais_le_budget(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (Plat::all() as $plat) {
            foreach ([700, 900, 1000, 1234, 2000, 3500, 5000, 12345] as $budget) {
                $proposition = AssistantBudget::pourPlat($plat, $budget);
                if ($proposition->suffisant) {
                    $this->assertLessThanOrEqual($budget, $proposition->total(), "{$plat->nom} avec {$budget} F");
                    $this->assertGreaterThan(0, $proposition->total());
                } else {
                    $this->assertGreaterThan($budget, $proposition->budgetMinimum, "{$plat->nom} avec {$budget} F");
                }
            }
        }
    }

    public function test_budget_insuffisant_annonce_le_budget_minimum(): void
    {
        $this->marcheDuRiz();

        $proposition = AssistantBudget::pourPlat($this->riz(), 500);
        $this->assertFalse($proposition->suffisant);
        $this->assertSame(875, $proposition->budgetMinimum);

        $this->get(route('assistant', ['budget' => 500, 'plat' => 'riz-sauce-tomate']))
            ->assertOk()->assertSee('ne suffit pas pour l')->assertSee('Composer avec');
    }

    public function test_quantites_minimales_puis_ingredients_introuvables(): void
    {
        $this->marcheDuRiz();

        $proposition = AssistantBudget::pourPlat($this->riz(), 1000);
        $this->assertTrue($proposition->suffisant);
        $this->assertSame(875, $proposition->total());
        $cubes = collect($proposition->lignes)->firstWhere('libelle', 'Cubes');
        $this->assertEquals(2, $cubes->quantite, 'Quantité minimale de la fiche : 2 cubes.');
        $this->assertSame(['Poisson fumé'], array_column($proposition->manquants, 'libelle'));

        $this->get(route('assistant', ['budget' => 1000, 'plat' => 'riz-sauce-tomate']))
            ->assertOk()->assertSee('Pas trouvé au marché aujourd')->assertSee('poisson fumé (facultatif)');
    }

    public function test_seules_les_offres_disponibles_et_a_jour_de_marchands_actifs(): void
    {
        [$ama] = $this->marcheDuRiz();
        $ancien = $this->marchandise($this->marchand('91000004'), 'Riz brisé', 300, null, 'bol', 'Céréales');
        $ancien->forceFill(['prix_maj_le' => now()->subDays(20)])->saveQuietly();
        $this->marchandise($this->marchand('91000005', ['statut' => StatutMarchand::Suspendu]), 'Riz du nord', 250, null, 'bol', 'Céréales');
        $this->marchandise($this->marchand('91000006'), 'Riz épuisé', 200, null, 'bol', 'Céréales')->update(['disponible' => false]);

        $riz = collect(AssistantBudget::pourPlat($this->riz(), 1000)->lignes)->firstWhere('libelle', 'Riz');

        $this->assertSame('Riz local', $riz->choix->designation);
        $this->assertSame($ama->id, $riz->choix->marchand_id);
        $this->assertSame(['Riz local'], $riz->offres->pluck('designation')->all());
    }

    public function test_les_vendeurs_les_plus_proches_si_le_client_partage_sa_position(): void
    {
        [$ama] = $this->marcheDuRiz();
        $loin = $this->marchand('91000007', ['latitude' => $ama->latitude + 0.004, 'longitude' => $ama->longitude]);
        $this->marchandise($loin, 'Riz de Kara', 450, null, 'bol', 'Céréales');

        $parPrix = AssistantBudget::pourPlat($this->riz(), 1000, $loin->latitude, $loin->longitude);
        $this->assertSame('Riz local', collect($parPrix->lignes)->firstWhere('libelle', 'Riz')->choix->designation);

        $parProximite = AssistantBudget::pourPlat($this->riz(), 1000, $loin->latitude, $loin->longitude, AssistantBudget::PROCHE);
        $this->assertSame('Riz de Kara', collect($parProximite->lignes)->firstWhere('libelle', 'Riz')->choix->designation);
        $this->assertLessThanOrEqual(1000, $parProximite->total());
    }

    public function test_un_mot_mene_au_plat_ou_au_produit(): void
    {
        $this->marcheDuRiz();
        $this->marchandise($this->marchand('91000008'), 'Charbon de bois', 200, null, 'tas', 'Divers');

        // « akoumé » est un mot-clé de la fiche « Pâte de maïs, sauce gombo ».
        $this->get(route('assistant', ['budget' => 1000, 'q' => 'akoumé']))->assertOk()->assertSee('Pâte de maïs, sauce gombo avec');

        // Sans fiche plat : autant de tas de charbon que le budget le permet.
        $produit = AssistantBudget::pourProduit('charbon', 1000);
        $this->assertEquals(5, $produit->lignes[0]->quantite);
        $this->assertSame(1000, $produit->total());
        $this->get(route('assistant', ['budget' => 1000, 'q' => 'charbon']))->assertOk()->assertSee('Charbon de bois');

        // Deux fiches correspondent : le client choisit, ou prend le produit seul.
        Plat::create(['marche_id' => $this->riz()->marche_id, 'nom' => 'Riz gras', 'mots_cles' => 'riz', 'actif' => true])
            ->ingredients()->create(['libelle' => 'Riz', 'mot_cle' => 'riz', 'essentiel' => true, 'part' => 100, 'quantite_min' => 1]);
        $this->get(route('assistant', ['budget' => 1000, 'q' => 'riz']))
            ->assertOk()->assertSee('Plusieurs plats correspondent')->assertSee('Riz gras')->assertSee(Typographie::texte('Seulement « riz »'), false);
    }

    public function test_le_formulaire_signale_un_budget_ou_un_plat_manquant(): void
    {
        $this->listes();
        $this->get(route('assistant'))->assertOk()->assertSee('Mon budget, mon panier')->assertSee('Riz sauce tomate');
        $this->get(route('assistant', ['budget' => '', 'plat' => '']))
            ->assertOk()->assertSee('Indiquez votre budget en francs')->assertSee('Choisissez un plat');
    }

    public function test_commander_ignore_ce_qui_n_est_plus_en_vente(): void
    {
        $this->marcheDuRiz();
        $retire = $this->marchandise($this->marchand('91000009'), 'Riz retiré', 300, null, 'bol', 'Céréales');
        $retire->update(['disponible' => false]);

        $this->post(route('assistant.commander'), ['articles' => [$retire->id => 1]])->assertSessionHas('erreur');
        $this->assertSame([], session('panier.articles', []));
    }
}
