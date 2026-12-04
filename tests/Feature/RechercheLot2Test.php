<?php

namespace Tests\Feature;

use App\Models\Marchand;
use App\Models\Recherche;
use App\Models\Synonyme;
use App\Models\VisiteMarchand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreeDesDonnees;
use Tests\TestCase;

/** Recherche du lot 2 : synonymes (REC-07, RG-18), suggestions et recherches fréquentes (REC-08), ACC-08, RG-19, MAR-06. */
class RechercheLot2Test extends TestCase
{
    use CreeDesDonnees, RefreshDatabase;

    public function test_les_synonymes_marchent_dans_les_deux_sens(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001');
        $this->marchandise($ama, 'Arachide décortiquée', 600, null, 'bol', 'Légumineuses');
        $this->marchandise($this->marchand('91000002'), 'Cacahuète grillée', 250, null, 'sachet', 'Produits transformés');

        $this->get(route('recherche', ['q' => 'cacahuètes']))->assertOk()
            ->assertSee('Arachide décortiquée')->assertSee('Cacahuète grillée')->assertSee('2 offres trouvées');
        $this->get(route('recherche', ['q' => 'arachide']))->assertOk()->assertSee('Cacahuète grillée');

        // Un synonyme désactivé n'est plus utilisé.
        Synonyme::where('terme', 'cacahuète')->update(['actif' => false]);
        app()->forgetInstance('synonymes.actifs');
        $this->get(route('recherche', ['q' => 'cacahuète']))->assertOk()->assertDontSee('Arachide décortiquée');
    }

    public function test_chaque_mot_commence_un_mot_du_texte(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001');
        $this->marchandise($ama, 'Sel fin', 25, null, 'sachet', 'Alimentaire (épicerie)');
        $this->marchandise($ama, 'Vaisselle en plastique', 1500, null, 'pièce', 'Ustensiles et articles ménagers');

        $this->get(route('recherche', ['q' => 'sel']))->assertOk()->assertSee('Sel fin')->assertDontSee('Vaisselle');
        $this->get(route('recherche', ['q' => 'vaiss']))->assertOk()->assertSee('Vaisselle en plastique');
    }

    public function test_suggestions_pendant_la_frappe(): void
    {
        $this->listes();
        $fati = $this->marchand('91000002');
        $this->marchandise($fati, 'Tomate fraîche', 200);
        $this->marchandise($fati, 'Tomate cerise', 300);

        $this->getJson(route('recherche.suggestions', ['q' => 'tom']))->assertOk()
            ->assertJsonPath('suggestions.0.texte', 'Tomate cerise')
            ->assertJsonFragment(['texte' => 'Tomate fraîche', 'type' => 'produit']);
        $this->getJson(route('recherche.suggestions', ['q' => 'fruits']))->assertOk()
            ->assertJsonFragment(['texte' => 'Fruits et légumes', 'type' => 'rayon']);
        $this->getJson(route('recherche.suggestions', ['q' => 'cacah']))->assertOk()
            ->assertJsonFragment(['texte' => 'cacahuète']);

        // Champ vide : les recherches fréquentes.
        $this->get(route('recherche', ['q' => 'tomate']));
        $this->getJson(route('recherche.suggestions', ['q' => '']))->assertOk()
            ->assertJsonPath('titre', 'Recherches fréquentes')
            ->assertJsonFragment(['texte' => 'tomate', 'type' => 'frequente']);
    }

    public function test_recherches_frequentes_et_apparitions_comptees_une_fois_par_visiteur(): void
    {
        $this->listes();
        $fati = $this->marchand('91000002');
        $this->marchandise($fati, 'Tomate fraîche', 200);

        $this->get(route('recherche', ['q' => 'Tomates']));
        $this->get(route('recherche', ['q' => 'tomate', 'tri' => 'prix']));
        $this->assertSame(1, Recherche::where('terme', 'tomate')->value('nombre'));
        $this->assertSame(1, VisiteMarchand::where('marchand_id', $fati->id)->value('apparitions'));

        $this->flushSession();
        $this->get(route('recherche', ['q' => 'tomate']));
        $this->assertSame(2, Recherche::where('terme', 'tomate')->value('nombre'));
        $this->assertSame(2, VisiteMarchand::where('marchand_id', $fati->id)->value('apparitions'));

        $this->get(route('recherche'))->assertOk()->assertSee('Souvent cherchés au marché');
    }

    public function test_les_vues_de_la_vitrine(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001');

        $this->get(route('vitrine', $ama))->assertOk();
        $this->get(route('vitrine', $ama))->assertOk();
        $this->assertSame(1, VisiteMarchand::where('marchand_id', $ama->id)->value('vues'), 'Une vue par visiteur et par jour.');

        // Le marchand qui regarde sa propre vitrine ne compte pas.
        $this->flushSession();
        $this->actingAs($ama->user)->get(route('vitrine', $ama))->assertOk();
        $this->assertSame(1, VisiteMarchand::where('marchand_id', $ama->id)->value('vues'));
    }

    public function test_presents_aujourd_hui(): void
    {
        $this->listes();
        $aujourdhui = Marchand::codeJour();
        $autreJour = $aujourdhui === 'lun' ? 'mar' : 'lun';
        $present = $this->marchand('91000001', ['nom_commercial' => 'Étal présent', 'jours_presence' => [$aujourdhui]]);
        $absent = $this->marchand('91000002', ['nom_commercial' => 'Étal absent', 'jours_presence' => [$autreJour]]);
        $this->marchandise($present, 'Oignon violet', 100);
        $this->marchandise($absent, 'Oignon blanc', 90);

        $this->get(route('recherche', ['q' => 'oignon']))->assertOk()->assertSee('Présent aujourd')->assertSee('Absent aujourd');
        $this->get(route('recherche', ['q' => 'oignon', 'present' => 1]))->assertOk()
            ->assertSee('Oignon violet')->assertDontSee('Oignon blanc');
        $this->get(route('categories.show', ['categorie' => 'fruits-et-legumes', 'present' => 1]))->assertOk()
            ->assertSee('Étal présent')->assertDontSee('Étal absent');
        $this->get(route('commande.creer', $absent))->assertOk()->assertSee("n'est pas au marché aujourd'hui", false);
    }

    public function test_prix_a_confirmer_puis_confirmes_par_le_marchand(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001');
        $riz = $this->marchandise($ama, 'Riz local', 400, null, 'bol', 'Céréales');
        $riz->forceFill(['prix_maj_le' => now()->subDays(15)])->saveQuietly();

        $this->assertTrue($riz->fresh()->prixAConfirmer());
        $this->get(route('recherche', ['q' => 'riz']))->assertOk()->assertSee('Prix à confirmer');
        $this->get(route('vitrine', $ama))->assertOk()->assertSee('Prix à confirmer');

        // En enregistrant sa liste, le marchand confirme ses prix (même sans les changer).
        $this->actingAs($ama->user)->get(route('marchand.tableau'))->assertOk()->assertSee('1 prix à confirmer');
        $this->post(route('marchand.marchandises.rapide'), ['m' => [$riz->id => ['prix' => 400, 'disponible' => 1]]])
            ->assertSessionHas('succes', 'Prix confirmés pour 14 jours.');
        $this->assertFalse($riz->fresh()->prixAConfirmer());
    }
}
