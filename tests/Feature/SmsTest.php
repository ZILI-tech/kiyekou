<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutMarchand;
use App\Models\Commande;
use App\Models\Marchand;
use App\Models\Marche;
use App\Models\SmsEnvoi;
use App\Services\Sms;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as RequeteHttp;
use Illuminate\Support\Facades\Http;
use Tests\CreeDesDonnees;
use Tests\TestCase;

/** SMS du lot 2 : INS-10, CMD-15 et tableau des notifications (section 8). */
class SmsTest extends TestCase
{
    use CreeDesDonnees, RefreshDatabase;

    private function commander(Marchand $marchand, string $telephone = '93000000'): Commande
    {
        $riz = $marchand->marchandises()->first() ?? $this->marchandise($marchand, 'Riz local', 400, null, 'bol', 'Céréales');
        $this->post(route('commande.enregistrer', $marchand), ['articles' => [$riz->id => 2], 'client_nom' => 'Afi', 'client_telephone' => $telephone]);

        return Commande::latest('id')->firstOrFail();
    }

    public function test_les_evenements_de_commande_preparent_les_sms(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001', ['nom_commercial' => 'Étal Ama']);

        // Nouvelle commande : SMS au marchand, préparé dans le journal sans rien envoyer.
        $commande = $this->commander($ama);
        $sms = SmsEnvoi::where('evenement', 'nouvelle_commande')->firstOrFail();
        $this->assertSame('91000001', $sms->telephone);
        $this->assertSame(SmsEnvoi::SIMULE, $sms->statut);
        $this->assertStringContainsString($commande->code, $sms->message);
        $this->assertStringContainsString('93 00 00 00', $sms->message);

        // Commande prête : SMS au client, avec le lien de son QR code (CMD-15).
        $this->actingAs($ama->user)->post(route('marchand.commandes.prete', $commande->code));
        $prete = SmsEnvoi::where('evenement', 'commande_prete')->firstOrFail();
        $this->assertSame('93000000', $prete->telephone);
        $this->assertStringContainsString('vous attend chez Étal Ama', $prete->message);
        $this->assertStringContainsString(route('commande.suivi', $commande->code), $prete->message);
        $this->assertSame(1, $prete->segments);

        // Annulation par le marchand : SMS au client avec le motif.
        $deuxieme = $this->commander($ama, '93000001');
        $this->post(route('marchand.commandes.annuler', $deuxieme->code), ['motif' => 'Rupture de stock']);
        $this->assertStringContainsString('Motif : Rupture de stock', SmsEnvoi::where('evenement', 'commande_annulee')->where('telephone', '93000001')->value('message'));

        // Annulation par le client : SMS au marchand.
        auth()->logout();
        $troisieme = $this->commander($ama, '93000002');
        $this->post(route('commande.annuler', $troisieme->code));
        $this->assertTrue(SmsEnvoi::where('evenement', 'commande_annulee')->where('telephone', '91000001')->exists());
    }

    public function test_un_evenement_desactive_n_envoie_pas_de_sms(): void
    {
        $this->listes();
        Marche::courant()->update(['sms_evenements' => ['commande_prete']]);
        $this->commander($this->marchand('91000001'));

        $this->assertSame(0, SmsEnvoi::count());
    }

    public function test_le_pilote_http_envoie_a_l_agregateur(): void
    {
        config([
            'kiyekou.sms.pilote' => 'http',
            'kiyekou.sms.expediteur' => 'MARCHE',
            'kiyekou.sms.http.url' => 'https://sms.exemple.tg/api/envoi',
            'kiyekou.sms.http.jeton' => 'cle-secrete',
            'kiyekou.sms.http.champs_fixes' => '{"compte":"kiyekou"}',
        ]);
        Http::fake(['sms.exemple.tg/*' => Http::response(['id' => 'abc'], 200)]);
        $this->listes();

        $envoi = Sms::envoyer('+228 90 12 34 56', 'Votre commande est prête « ok »', 'test');

        $this->assertSame(SmsEnvoi::ENVOYE, $envoi->statut);
        Http::assertSent(fn (RequeteHttp $r) => $r->url() === 'https://sms.exemple.tg/api/envoi'
            && $r['to'] === '+22890123456'
            && $r['message'] === 'Votre commande est prete "ok"'
            && $r['from'] === 'MARCHE'
            && $r['compte'] === 'kiyekou'
            && $r->hasHeader('Authorization', 'Bearer cle-secrete'));
    }

    public function test_un_echec_du_fournisseur_ne_bloque_pas_la_commande(): void
    {
        config(['kiyekou.sms.pilote' => 'http', 'kiyekou.sms.http.url' => 'https://sms.exemple.tg/api']);
        Http::fake(['*' => Http::response('Crédit épuisé', 402)]);
        $this->listes();

        $commande = $this->commander($this->marchand('91000001'));

        $this->assertNotNull($commande);
        $sms = SmsEnvoi::firstOrFail();
        $this->assertSame(SmsEnvoi::ECHEC, $sms->statut);
        $this->assertStringContainsString('402', $sms->reponse);
    }

    public function test_alerte_avant_l_expiration_d_une_commande(): void
    {
        $this->listes();
        $ama = $this->marchand('91000001');
        $commande = $this->commander($ama);
        SmsEnvoi::query()->delete();

        $this->artisan('kiyekou:alerter-expirations')->assertSuccessful();
        $this->assertSame(0, SmsEnvoi::count(), 'Pas encore : il reste 48 heures.');

        $this->travel(43)->hours();
        $this->artisan('kiyekou:alerter-expirations')->assertSuccessful();
        $this->artisan('kiyekou:alerter-expirations')->assertSuccessful();

        $this->assertNotNull($commande->fresh()->alerte_expiration_le);
        $this->assertSame(2, SmsEnvoi::where('evenement', 'expiration_proche')->count(), 'Un SMS au marchand, un au client, une seule fois.');
        $this->assertTrue($ama->user->notifications()->where('data', 'like', '%expire le%')->exists());
        $this->assertTrue($commande->fresh()->expireBientot());
        $this->get(route('commande.suivi', $commande->code))->assertSee('Bientôt expirée');
    }

    public function test_identifiants_et_decisions_par_sms(): void
    {
        $this->listes();
        $agent = $this->compte(Role::Agent, '90000002');
        $direction = $this->compte(Role::Direction, '90000001');

        // INS-10 : le marchand inscrit par un agent reçoit son numéro et son code secret.
        // Le code part chez le fournisseur, mais le journal de la direction le masque.
        config(['kiyekou.sms.pilote' => 'http', 'kiyekou.sms.http.url' => 'https://sms.exemple.tg/api']);
        Http::fake(['*' => Http::response(['id' => 'abc'], 200)]);
        $this->actingAs($agent)->post(route('agent.marchands.store'), $this->ficheValide());
        $code = session('code_secret');
        $sms = SmsEnvoi::where('evenement', 'identifiants')->firstOrFail();
        $this->assertSame('97112233', $sms->telephone);
        $this->assertSame(SmsEnvoi::ENVOYE, $sms->statut);
        $this->assertStringNotContainsString($code, $sms->message);
        $this->assertStringContainsString('code secret ******', $sms->message);
        Http::assertSent(fn (RequeteHttp $r) => str_contains((string) $r['message'], 'code secret '.$code));
        config(['kiyekou.sms.pilote' => 'journal']);
        $this->get(route('agent.identifiants', Marchand::firstOrFail()))->assertOk();

        // Validation d'une auto-inscription, puis suspension : SMS au marchand.
        $enAttente = $this->marchand('91000005', ['statut' => StatutMarchand::EnAttente, 'nom_commercial' => 'Fruits Akossiwa']);
        $this->actingAs($direction)->post(route('direction.marchands.valider', $enAttente));
        $this->assertStringContainsString('Fruits Akossiwa est validée', SmsEnvoi::where('telephone', '91000005')->latest('id')->value('message'));
        $this->post(route('direction.marchands.suspendre', $enAttente), ['motif' => 'Emplacement non autorisé']);
        $this->assertStringContainsString('Motif : Emplacement non autorisé', SmsEnvoi::where('telephone', '91000005')->latest('id')->value('message'));

        // Nouveau code secret : il part aussi par SMS, masqué dans le journal.
        $this->post(route('direction.marchands.code', $enAttente));
        $message = SmsEnvoi::where('telephone', '91000005')->latest('id')->value('message');
        $this->assertStringContainsString('votre nouveau code secret est ******', $message);
        $this->assertStringNotContainsString(session('code_secret'), $message);
    }

    public function test_la_suspension_previent_les_clients_des_commandes_en_cours(): void
    {
        $this->listes();
        $direction = $this->compte(Role::Direction, '90000001');
        $ama = $this->marchand('91000001', ['nom_commercial' => 'Étal Ama']);
        $this->commander($ama, '93000005');

        $this->actingAs($direction)->post(route('direction.marchands.suspendre', $ama), ['motif' => 'Contrôle']);

        $this->assertStringContainsString('Étal Ama est suspendu', SmsEnvoi::where('evenement', 'marchand_suspendu')->where('telephone', '93000005')->value('message'));
    }

    public function test_textes_gsm_et_nombre_de_sms(): void
    {
        $this->assertSame('prete, "ok" - merci...', Sms::texteGsm('prête, « ok » — merci…'));
        $this->assertSame('KIYèKOU à Sokodé', Sms::texteGsm('KIYèKOU à Sokodé'), 'è, à et é font partie de l\'alphabet GSM.');
        $this->assertSame(1, Sms::segments(str_repeat('a', 160)));
        $this->assertSame(2, Sms::segments(str_repeat('a', 161)));
        $this->assertSame(2, Sms::segments(str_repeat('€', 81)), 'Le symbole euro compte double.');
    }

    public function test_journal_et_sms_de_test_pour_la_direction(): void
    {
        $this->listes();
        $this->actingAs($this->compte(Role::Direction, '90000001'));

        $this->post(route('direction.sms.test'), ['telephone' => '90 12 34 56'])->assertSessionHas('succes');
        $this->assertTrue(SmsEnvoi::where('evenement', 'test')->where('telephone', '90123456')->exists());

        $this->get(route('direction.sms.index'))->assertOk()->assertSee('Mode journal')->assertSee('90 12 34 56')->assertSee('SMS de test');
        $this->get(route('direction.sms.index', ['statut' => 'echec']))->assertOk()->assertSee('Aucun SMS');
    }
}
