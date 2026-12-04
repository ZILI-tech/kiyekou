<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Commande;
use App\Models\Marchand;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Chaque écran s'affiche sans erreur, avec les données de démonstration, pour chaque profil. */
class EcransTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function utilisateur(string $telephone): User
    {
        return User::where('telephone', $telephone)->firstOrFail();
    }

    private function verifier(array $adresses): void
    {
        foreach ($adresses as $adresse) {
            $reponse = $this->get($adresse);
            $this->assertSame(200, $reponse->getStatusCode(), "La page {$adresse} répond {$reponse->getStatusCode()}.\n".substr((string) $reponse->getContent(), 0, 600));
        }
    }

    public function test_ecrans_publics(): void
    {
        $ama = Marchand::whereHas('user', fn ($q) => $q->where('telephone', '91000001'))->firstOrFail();
        $categorie = Categorie::whereNull('parent_id')->where('slug', 'vivrier')->firstOrFail();

        $this->verifier([
            route('accueil'), route('categories.index'), route('categories.show', $categorie),
            route('recherche'), route('recherche', ['q' => 'riz']), route('recherche', ['q' => 'piment', 'tri' => 'proche']),
            route('recherche', ['q' => 'zzzz introuvable']), route('recherche', ['premiere' => 1]),
            route('plan'), route('plan.donnees'), route('vitrine', $ama), route('commande.creer', $ama),
            route('suivi'), route('commande.suivi', 'KYK-AMA234'), route('commande.suivi', 'KYK-AMA567'),
            route('commande.statut', 'KYK-AMA234'),
            route('connexion'), route('inscription'), route('inscription.marchand'), route('code.oublie'),
        ]);
        $this->get(route('commande.qr', 'KYK-AMA234'))->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->get(route('commande.suivi', 'KYK-NEXIST'))->assertNotFound();
        $this->get('/une-page-qui-n-existe-pas')->assertNotFound()->assertSee('Page introuvable');
    }

    public function test_ecrans_marchand(): void
    {
        $ama = $this->utilisateur('91000001');
        $this->actingAs($ama);
        $marchandise = $ama->marchand->marchandises()->firstOrFail();
        $commandes = $ama->marchand->commandes()->pluck('code');

        $this->verifier([
            route('marchand.tableau'), route('marchand.commandes.index'),
            route('marchand.commandes.index', ['statut' => 'terminees']),
            route('marchand.scanner'), route('marchand.marchandises.index'), route('marchand.marchandises.create'),
            route('marchand.marchandises.edit', $marchandise), route('marchand.ventes.index'),
            route('marchand.ventes.index', ['jour' => now()->subDay()->toDateString()]),
            route('marchand.statistiques'), route('marchand.statistiques', ['periode' => 'mois']),
            route('marchand.fiche'), route('notifications'),
        ]);
        foreach ($commandes->take(15) as $code) {
            $this->verifier([route('marchand.commandes.show', $code)]);
        }
        $this->get(route('notifications.compte'))->assertOk()->assertJsonStructure(['non_lues']);

        // Marchande en attente de validation : tableau de bord accessible, avec le bandeau.
        $this->actingAs($this->utilisateur('91000013'));
        $this->get(route('marchand.tableau'))->assertOk()->assertSee('aura validé votre fiche');
    }

    public function test_ecrans_direction(): void
    {
        $this->actingAs($this->utilisateur('90000001'));
        $ama = Marchand::firstOrFail();

        $this->verifier([
            route('direction.tableau'), route('direction.marchands.index'),
            route('direction.marchands.index', ['statut' => 'en_attente', 'q' => 'ama', 'sexe' => 'F']),
            route('direction.marchands.show', $ama), route('direction.validations'),
            route('direction.carte'), route('direction.carte.donnees'),
            route('direction.comptes.index'), route('direction.comptes.create'),
            route('direction.parametres'), route('direction.exports'), route('direction.journal'),
            route('agent.index'), route('agent.marchands.create'), route('agent.marchands.edit', $ama),
            route('agent.marchandises.index', $ama), route('notifications'),
        ]);
        foreach (['categories', 'secteurs', 'types', 'zones', 'unites'] as $liste) {
            $this->verifier([route('direction.listes.index', $liste), route('direction.listes.create', $liste)]);
        }
        $this->verifier([route('direction.listes.edit', ['liste' => 'categories', 'id' => Categorie::first()->id])]);

        foreach ([route('direction.marchands.export'), route('direction.exports.commandes'), route('direction.exports.ventes')] as $export) {
            $reponse = $this->get($export);
            $reponse->assertOk();
            $this->assertStringContainsString('text/csv', $reponse->headers->get('Content-Type'));
        }
    }

    public function test_ecrans_agent_et_client(): void
    {
        $this->actingAs($this->utilisateur('90000002'));
        $marchand = Marchand::where('inscrit_par', auth()->id())->firstOrFail();
        $this->verifier([
            route('agent.index'), route('agent.marchands.create'), route('agent.marchands.edit', $marchand),
            route('agent.marchandises.index', $marchand), route('accueil'),
        ]);

        $this->actingAs($this->utilisateur('92000001'));
        $this->verifier([route('client.compte'), route('notifications'), route('accueil'), route('recherche', ['q' => 'tomate'])]);
        $this->assertTrue(Commande::where('client_telephone', '92000001')->exists());
    }
}
