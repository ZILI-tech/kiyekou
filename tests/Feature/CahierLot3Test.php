<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Annonce;
use App\Models\Marchandise;
use App\Models\Marche;
use App\Models\Plat;
use App\Models\ProduitSuivi;
use App\Models\RelevePrix;
use App\Models\SmsEnvoi;
use App\Models\Unite;
use App\Models\Zone;
use App\Notifications\AnnoncePubliee;
use App\Services\AssistantBudget;
use App\Services\SuiviPrix;
use App\Support\Typographie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\CreeDesDonnees;
use Tests\TestCase;

/** Exigences du lot 3 du cahier des charges : REC-09, BUD-08, DIR-12 et DIR-13. */
class CahierLot3Test extends TestCase
{
    use CreeDesDonnees, RefreshDatabase;

    public function test_prix_ramenes_au_kilo_et_au_litre(): void
    {
        $this->assertSame(['base' => 'kg', 'quantite' => 25.0], Marchandise::quantiteDansTexte('Riz long grain, sac de 25 kg'));
        $this->assertSame(['base' => 'kg', 'quantite' => 0.4], Marchandise::quantiteDansTexte('Lait en poudre 400 g'));
        $this->assertSame(['base' => 'l', 'quantite' => 1.5], Marchandise::quantiteDansTexte('Huile, bouteille 1,5 L'));
        $this->assertNull(Marchandise::quantiteDansTexte('Riz 1er choix'));

        $this->listes();
        $ama = $this->marchand('91000001');
        $bol = $this->marchandise($ama, 'Riz local', 400, null, 'bol', 'Céréales');
        $bol->update(['contenance' => 0.8, 'contenance_unite' => 'kg']);
        $kilo = $this->marchandise($ama, 'Riz parfumé', 700, null, 'kilogramme', 'Céréales');
        $sac = $this->marchandise($ama, 'Riz long grain, sac de 25 kg', 15000, null, 'sac', 'Céréales');
        $tas = $this->marchandise($ama, 'Riz brisé', 200, null, 'tas', 'Céréales');

        $this->assertSame(500, $bol->fresh()->prixReference()['prix']);
        $this->assertSame(600, $sac->prixReference()['prix']);
        $this->assertNull($kilo->prixReferenceTexte(), 'Vendu au kilo : rien à ajouter.');
        $this->assertNull($tas->prixReference());

        // Recherche triée au kilo : le bol (500 F/kg), le sac (600 F/kg), le kilo (700 F/kg), puis le tas sans poids connu.
        $reponse = $this->get(route('recherche', ['q' => 'riz', 'tri' => 'kilo']))->assertOk();
        $reponse->assertSeeInOrder(['Riz local', 'Riz long grain, sac de 25 kg', 'Riz parfumé', 'Riz brisé']);
        $reponse->assertSee('≈ '.fcfa(500).' le kilo')->assertSee('≈ '.fcfa(600).' le kilo');
        $this->get(route('recherche', ['q' => 'riz']))->assertSee('Prix au kilo');

        // La direction donne une équivalence à une unité.
        $this->actingAs($this->compte(Role::Direction, '90000001'));
        $sacUnite = Unite::where('nom', 'sac')->first();
        $this->put(route('direction.listes.update', ['unites', $sacUnite->id]), ['nom' => 'sac', 'abreviation' => 'sac', 'quantite_base' => 50, 'base' => 'kg'])->assertRedirect();
        $this->assertSame('50 kg', $sacUnite->fresh()->equivalence());

        // Le marchand précise le poids de son bol.
        $this->actingAs($ama->user)->put(route('marchand.marchandises.update', $bol), [
            'categorie_id' => $bol->categorie_id, 'unite_id' => $bol->unite_id, 'designation' => 'Riz local', 'prix' => 450,
            'contenance' => 0.9, 'contenance_unite' => 'kg', 'visible' => 1, 'disponible' => 1,
        ])->assertRedirect();
        $this->assertSame(500, $bol->fresh()->prixReference()['prix']);
    }

    public function test_assistant_suit_le_nombre_de_personnes(): void
    {
        $this->assertSame(1.0, AssistantBudget::minimumPour(0.5, 1.5));
        $this->assertSame(4.0, AssistantBudget::minimumPour(2, 2));
        $this->assertSame(1.0, AssistantBudget::minimumPour(1, 0.5));

        $this->listes();
        $ama = $this->marchand('91000001');
        $this->marchandise($ama, 'Riz local', 400, null, 'bol', 'Céréales');
        $this->marchandise($ama, 'Huile végétale', 150, null, 'sachet', 'Alimentaire (épicerie)');
        $plat = Plat::create(['marche_id' => Marche::courant()->id, 'nom' => 'Riz à l\'huile', 'personnes' => 4]);
        $plat->ingredients()->create(['libelle' => 'Riz', 'mot_cle' => 'riz', 'essentiel' => true, 'part' => 80, 'quantite_min' => 1]);
        $plat->ingredients()->create(['libelle' => 'Huile', 'mot_cle' => 'huile', 'essentiel' => true, 'part' => 20, 'quantite_min' => 1]);

        $this->assertSame(550, AssistantBudget::pourPlat($plat, 300)->budgetMinimum);
        $this->assertSame(1100, AssistantBudget::pourPlat($plat, 300, personnes: 8)->budgetMinimum);

        $this->get(route('assistant', ['budget' => 1000, 'plat' => $plat->slug, 'personnes' => 8]))
            ->assertOk()->assertSee('Pour 8 personnes')->assertSee(fcfa(1100));
        $this->get(route('assistant', ['budget' => 1000, 'plat' => $plat->slug]))->assertOk()->assertSee('Pour 4 personnes');
    }

    public function test_suivi_hebdomadaire_des_prix_de_premiere_necessite(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001');
        $this->marchandise($ama, 'Riz parfumé', 700, null, 'kilogramme', 'Céréales');
        $this->marchandise($ama, 'Riz long grain, sac de 25 kg', 15000, null, 'sac', 'Céréales');
        $riz = ProduitSuivi::where('mot_cle', 'riz')->firstOrFail();

        $this->assertSame(['600', '700'], SuiviPrix::prixDuJour($riz)->sort()->values()->map(fn ($p) => (string) $p)->all());
        SuiviPrix::relever();
        SuiviPrix::relever();
        $releve = RelevePrix::where('produit_suivi_id', $riz->id)->sole();
        $this->assertSame([650, 600, 700, 2], [$releve->prix_moyen, $releve->prix_min, $releve->prix_max, $releve->offres]);

        RelevePrix::create(['produit_suivi_id' => $riz->id, 'jour' => today()->subWeek()->toDateString(), 'prix_moyen' => 600, 'prix_min' => 550, 'prix_max' => 650, 'offres' => 2]);
        $semaines = SuiviPrix::semaines($riz, 4);
        $this->assertCount(4, $semaines);
        $this->assertSame(650, $semaines->last()['moyenne']);
        $this->assertEqualsWithDelta(8.3, SuiviPrix::variation($semaines), 0.1);

        $this->actingAs($this->compte(Role::Direction, '90000001'));
        $this->get(route('direction.prix.index'))->assertOk()->assertSee('Riz')->assertSee(fcfa(650))->assertSee(Typographie::texte('+8,3 % en une semaine'));
        $export = $this->get(route('direction.prix.export'))->assertOk();
        $this->assertStringContainsString('Riz;"au kilo";', $export->streamedContent());

        $this->post(route('direction.prix.store'), ['nom' => 'Ciment', 'mot_cle' => 'ciment', 'comparaison' => 'u'.Unite::where('nom', 'sac')->value('id')])->assertRedirect();
        $ciment = ProduitSuivi::where('mot_cle', 'ciment')->sole();
        $this->assertSame('le sac', $ciment->reference());
        $this->post(route('direction.prix.basculer', $ciment))->assertRedirect();
        $this->assertFalse($ciment->fresh()->actif);
        $this->post(route('direction.prix.store'), ['nom' => 'X', 'mot_cle' => 'x', 'comparaison' => 'u999999'])->assertSessionHasErrors('comparaison');
    }

    public function test_annonces_aux_marchands(): void
    {
        $this->listes();
        $zones = Zone::orderBy('id')->take(2)->get();
        $ama = $this->marchand('91000001', ['zone_id' => $zones[0]->id]);
        $fati = $this->marchand('91000002', ['zone_id' => $zones[1]->id]);
        $direction = $this->compte(Role::Direction, '90000001');

        $this->actingAs($direction)->post(route('direction.annonces.store'), [
            'type' => 'reunion', 'titre' => 'Réunion du vivrier', 'texte' => 'Samedi à 15 h.', 'debut_le' => today()->toDateString(),
            'zone_id' => $zones[0]->id, 'par_sms' => 1,
        ])->assertRedirect(route('direction.annonces.index'))->assertSessionHas('succes', 'Annonce publiée : 1 marchand prévenu dans leur espace et par SMS.');

        $annonce = Annonce::sole();
        $this->assertSame(1, $ama->user->notifications()->where('type', AnnoncePubliee::class)->count());
        $this->assertSame(0, $fati->user->notifications()->count());
        $this->assertSame(1, SmsEnvoi::where('evenement', 'annonce')->where('telephone', '91000001')->count());

        // Le marchand la voit en tête de son tableau de bord, la marque comme lue, et elle reste dans ses annonces.
        $this->actingAs($ama->user)->get(route('marchand.tableau'))->assertOk()->assertSee('Réunion du vivrier')->assertSee('J\'ai lu');
        $this->post(route('marchand.annonces.lue', $annonce))->assertRedirect();
        $this->get(route('marchand.tableau'))->assertDontSee('Réunion du vivrier');
        $this->get(route('marchand.annonces'))->assertOk()->assertSee('Réunion du vivrier');
        $this->actingAs($fati->user)->post(route('marchand.annonces.lue', $annonce))->assertNotFound();

        // Fermeture programmée et visible des clients : rien n'est envoyé avant le jour venu.
        $this->actingAs($direction)->post(route('direction.annonces.store'), [
            'type' => 'fermeture', 'titre' => 'Fermé à Noël', 'texte' => 'Fermé le 25.', 'debut_le' => today()->addDays(2)->toDateString(),
            'publique' => 1, 'par_sms' => 1,
        ])->assertSessionHas('succes', fn ($m) => str_contains($m, 'programmée'));
        $this->assertSame(1, SmsEnvoi::where('evenement', 'annonce')->count());
        $this->get(route('accueil'))->assertDontSee('Fermé à Noël');
        $this->get(route('direction.annonces.index'))->assertOk()->assertSee('Programmée')->assertSee('En cours');

        $this->travel(2)->days();
        Artisan::call('kiyekou:diffuser-annonces');
        $this->assertSame(3, SmsEnvoi::where('evenement', 'annonce')->count());
        Artisan::call('kiyekou:diffuser-annonces');
        $this->assertSame(3, SmsEnvoi::where('evenement', 'annonce')->count(), 'Une seule diffusion.');
        $this->get(route('accueil'))->assertOk()->assertSee('Fermé à Noël');
    }
}
