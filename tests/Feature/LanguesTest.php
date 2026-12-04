<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Langue;
use App\Models\Traduction;
use App\Models\User;
use App\Notifications\CommandeExpiree;
use App\Services\PriseDeCommande;
use App\Services\Traductions;
use App\Support\TexteNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Tests\CreeDesDonnees;
use Tests\TestCase;

/** Langues locales (lot 3) : choix de la langue, traductions de la direction, espaces restés en français. */
class LanguesTest extends TestCase
{
    use CreeDesDonnees;
    use RefreshDatabase;

    private function langue(bool $actif = true): Langue
    {
        $langue = Langue::create(['code' => 'xx', 'nom' => 'Langue d\'essai', 'actif' => $actif, 'ordre' => 1]);
        Traductions::enregistrer($langue, 'Accueil', 'Afɔ-xx');
        Traductions::enregistrer($langue, 'Que cherchez-vous au marché ?', 'Nukà-xx ?');
        Traductions::enregistrer($langue, 'Le champ « :attribute » est obligatoire.', ':attribute — obligé-xx');
        Traductions::enregistrer($langue, 'Recherche de votre position…', 'Position-xx…');

        return $langue;
    }

    public function test_le_visiteur_choisit_une_langue_activee(): void
    {
        $this->listes();
        $this->get('/')->assertOk()->assertDontSee('data-choix-langue', false)->assertSee('<html lang="fr">', false);

        $this->langue();
        $this->get('/')->assertSee('data-choix-langue', false)->assertSee('Langue d&#039;essai', false);

        $this->from('/')->post(route('langue'), ['langue' => 'xx'])->assertRedirect('/');
        $this->get('/')->assertOk()
            ->assertSee('<html lang="xx">', false)
            ->assertSee('Afɔ-xx')
            ->assertSee('Nukà-xx')
            ->assertSee('Suivre ma commande')          // pas encore traduit : en français
            ->assertSee('window.KIYEKOU_TEXTES', false)
            ->assertSee('Position-xx', false);

        // Retour au français.
        $this->post(route('langue'), ['langue' => 'fr']);
        $this->get('/')->assertSee('<html lang="fr">', false)->assertDontSee('Afɔ-xx')->assertDontSee('window.KIYEKOU_TEXTES', false);
    }

    public function test_une_langue_inactive_ne_se_choisit_pas_sauf_pour_la_relire(): void
    {
        $this->listes();
        $langue = $this->langue(actif: false);

        $this->post(route('langue'), ['langue' => 'xx'])->assertSessionHasErrors('langue');
        $this->withSession(['langue' => 'xx'])->get('/')->assertDontSee('Afɔ-xx');

        $direction = User::factory()->create(['role' => Role::Direction]);
        $this->actingAs($direction)->post(route('direction.langues.apercu', $langue))->assertRedirect(route('accueil'));
        $this->get('/')->assertSee('Afɔ-xx')->assertSee('data-choix-langue', false);
        // L'espace direction reste en français, même pendant l'aperçu.
        $this->get(route('direction.langues.index'))->assertOk()->assertSee('<html lang="fr">', false)->assertSee('Langue d&#039;essai', false);
    }

    public function test_la_langue_suit_le_compte_et_les_messages_sont_traduits(): void
    {
        $this->listes();
        $this->langue();
        $marchand = $this->marchand();
        $user = $marchand->user;

        $this->actingAs($user)->post(route('langue'), ['langue' => 'xx']);
        $this->assertSame('xx', $user->fresh()->langue);

        // Nouvelle session : la langue du compte est reprise ; l'accueil marchand est traduit.
        $this->flushSession();
        $this->actingAs($user->fresh())->get(route('marchand.tableau'))->assertOk()->assertSee('<html lang="xx">', false)->assertSee('Afɔ-xx');

        // Message de validation traduit ligne à ligne, avec le nom du champ.
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->withSession(['langue' => 'xx'])->post(route('connexion.envoyer'), ['telephone' => '', 'password' => ''])
            ->assertSessionHasErrors(['telephone' => 'téléphone — obligé-xx']);

        // Notification gardée en français, lue dans la langue du marchand.
        app()->setLocale('xx');
        $article = $this->marchandise($marchand, 'Tomate', 500, 10);
        $client = ['client_nom' => 'Afi', 'client_telephone' => '92000009', 'client_whatsapp' => null, 'client_quartier' => null, 'heure_passage' => null, 'note' => null];
        $commande = PriseDeCommande::creer($marchand, PriseDeCommande::lignes($marchand, [$article->id => 1], []), $client, null);
        $donnees = (new CommandeExpiree($commande))->toArray($user);
        $this->assertSame(__('La commande :code a expiré : elle n\'a pas été retirée dans le délai.', ['code' => $commande->code], 'fr'), $donnees['message']);
        Traductions::enregistrer(Langue::first(), 'La commande :code a expiré : elle n\'a pas été retirée dans le délai.', ':code expiré-xx');
        app('translator')->setLoaded([]);
        $this->assertSame($commande->code.' expiré-xx', TexteNotification::affiche($donnees));
        app()->setLocale('fr');
    }

    public function test_espaces_direction_et_agent_restent_en_francais(): void
    {
        $this->listes();
        $this->langue();
        $agent = User::factory()->create(['role' => Role::Agent, 'langue' => 'xx']);

        $this->actingAs($agent)->withSession(['langue' => 'xx'])->get(route('agent.index'))->assertOk()->assertSee('<html lang="fr">', false);
    }

    public function test_la_direction_traduit_exporte_et_importe(): void
    {
        $this->listes();
        $direction = User::factory()->create(['role' => Role::Direction]);
        $this->actingAs($direction);

        $this->post(route('direction.langues.store'), ['code' => 'fr', 'nom' => 'Français'])->assertSessionHasErrors('code');
        $this->post(route('direction.langues.store'), ['code' => 'Kabiye', 'nom' => 'Kabɩyɛ'])->assertSessionHasErrors('code');
        $this->post(route('direction.langues.store'), ['code' => 'kbp', 'nom' => 'Kabɩyɛ'])->assertRedirect();
        $langue = Langue::where('code', 'kbp')->firstOrFail();
        $this->assertFalse($langue->actif);

        // Saisie : un marqueur oublié est refusé, le reste est enregistré.
        $cleAvecMarqueur = 'Commander chez :nom';
        $this->get(route('direction.langues.textes', [$langue, 'q' => 'Accueil']))->assertOk()->assertSee('name="traductions['.sha1('Accueil').']"', false);
        $this->post(route('direction.langues.enregistrer', $langue), ['traductions' => [
            sha1('Accueil') => 'Ɛsɩɩ',
            sha1($cleAvecMarqueur) => 'Ya sɔɔ',
        ]])->assertSessionHasErrors('traductions.'.sha1($cleAvecMarqueur));
        $this->assertSame(['Accueil' => 'Ɛsɩɩ'], Traductions::lignes('kbp'));

        // Fichier pour les traducteurs, puis import.
        $csv = $this->get(route('direction.langues.export', $langue))->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFfrancais;kbp\n", $csv);
        $this->assertStringContainsString("Accueil;Ɛsɩɩ\n", $csv);

        $fichier = UploadedFile::fake()->createWithContent('kbp.csv', "\xEF\xBB\xBFfrancais;kbp\n\"Commander chez :nom\";\":nom tɛ ya\"\nAccueil;\nTexte inconnu;Abc\n\"Mon panier\";\"Ma tɛ\"\n\"Total estimé\";\"Sans :montant\"\n");
        $this->post(route('direction.langues.import', $langue), ['fichier' => $fichier])->assertSessionHas('ecarts', fn ($ecarts) => count($ecarts) === 2);
        $this->assertSame(['Accueil' => 'Ɛsɩɩ', 'Commander chez :nom' => ':nom tɛ ya', 'Mon panier' => 'Ma tɛ'], collect(Traductions::lignes('kbp'))->sortKeys()->all());

        $this->put(route('direction.langues.update', $langue), ['nom' => 'Kabɩyɛ', 'ordre' => 2, 'actif' => 1])->assertRedirect();
        $this->assertSame(['kbp'], Langue::codesActifs());
        $this->get(route('direction.langues.index'))->assertSee('Proposée aux visiteurs');

        $this->delete(route('direction.langues.destroy', $langue))->assertRedirect(route('direction.langues.index'));
        $this->assertSame([], Langue::codesActifs());
        $this->assertSame(0, Traduction::count());
    }

    /** Le cache relit des tableaux, pas des objets : Laravel refuse de désérialiser des classes (cache.serializable_classes). */
    public function test_langues_et_traductions_se_relisent_depuis_un_vrai_cache(): void
    {
        config(['cache.default' => 'file']);
        Cache::flush();
        $langue = $this->langue();

        $this->assertSame(['xx'], Langue::codesActifs());   // écrit dans le cache
        $this->assertSame(['xx'], Langue::codesActifs());   // relu depuis le fichier
        $this->assertSame('Langue d\'essai', Langue::actives()->first()->nom);
        Traductions::lignes('xx');
        $this->assertSame('Afɔ-xx', Traductions::lignes('xx')['Accueil']);

        $langue->update(['actif' => false]);
        $this->assertSame([], Langue::codesActifs());
        Cache::flush();
    }

    public function test_la_liste_des_textes_est_a_jour(): void
    {
        $this->assertSame(0, Artisan::call('kiyekou:textes', ['--verifier' => true]), Artisan::output());
        $catalogue = Traductions::catalogue();
        foreach (['Accueil', 'Mon panier', 'Remettre au livreur', 'Commander chez :nom', 'Le champ « :attribute » est obligatoire.', 'Lundi', 'Information'] as $texte) {
            $this->assertArrayHasKey($texte, $catalogue);
        }
        // Les textes propres à l'espace direction n'y sont pas.
        $this->assertArrayNotHasKey('Ajouter une langue', $catalogue);
    }
}
