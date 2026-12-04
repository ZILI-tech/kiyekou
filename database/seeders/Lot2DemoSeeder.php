<?php

namespace Database\Seeders;

use App\Enums\StatutCommande;
use App\Models\Commande;
use App\Models\Marchand;
use App\Models\Marchandise;
use App\Models\Marche;
use App\Models\NumeroBloque;
use App\Models\Panier;
use App\Models\Plat;
use App\Models\Recherche;
use App\Models\Signalement;
use App\Models\User;
use App\Notifications\NouvelleCommande;
use App\Notifications\SignalementRecu;
use App\Notifications\StockBas;
use App\Services\AssistantBudget;
use App\Services\MessagesSms;
use App\Services\PriseDeCommande;
use App\Services\Sms;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Données de démonstration du lot 2, à lancer après les données du lot 1 :
 * panier de l'assistant budget (KYK-PAN234), commande proche de l'expiration (KYK-FAT345),
 * prix à confirmer, stock bas, visites des vitrines, recherches fréquentes, signalement,
 * numéro bloqué et SMS préparés. Peut être lancé sur une base du lot 1 déjà remplie.
 */
class Lot2DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Panier::where('code', 'KYK-PAN234')->exists() || ! $this->marchand('91000001')) {
            return;
        }
        mt_srand(2027);

        $this->prixEtStocks();
        $this->panierAssistant();
        $this->commandeBientotExpiree();
        $this->signalements();
        $this->visites();
        $this->recherches();
    }

    /** Prix « à confirmer » chez trois marchands (RG-19) et un stock bas chez Abla (MAR-07). */
    private function prixEtStocks(): void
    {
        foreach (['91000007', '91000009', '91000012'] as $i => $telephone) {
            $this->marchand($telephone)?->marchandises()->update(['prix_maj_le' => now()->subDays(18 + 4 * $i)]);
        }

        $abla = $this->marchand('91000003');
        $abla?->marchandises()->where('designation', 'Riz long grain')->update(['seuil_alerte' => 10]);
        $lait = $abla?->marchandises()->where('designation', 'Lait en poudre')->first();
        if ($lait) {
            $lait->forceFill(['quantite' => 4, 'seuil_alerte' => 10, 'alerte_stock_le' => now()->subHours(5)])->saveQuietly();
            $abla->user->notify(new StockBas($lait->load('unite')));
        }
    }

    /** Parcours 4 : 1 000 F pour un riz sauce tomate, commandé chez quatre vendeurs avec un seul QR code. */
    private function panierAssistant(): void
    {
        $plat = Plat::where('nom', 'Riz sauce tomate')->first();
        $proposition = $plat ? AssistantBudget::pourPlat($plat, 1000) : null;
        if (! $proposition?->suffisant) {
            return;
        }

        $creee = now()->subMinutes(40);
        $client = [
            'client_nom' => 'Yawo SODJI', 'client_telephone' => '93112233', 'client_whatsapp' => '93112233',
            'client_quartier' => 'Komah', 'heure_passage' => 'Vers midi', 'note' => null,
        ];
        $panier = Panier::create($client + [
            'code' => 'KYK-PAN234',
            'marche_id' => Marche::courant()->id,
            'total_estime' => $proposition->total(),
            'origine' => Panier::ASSISTANT,
            'budget' => 1000,
            'plat_id' => $plat->id,
        ]);
        $panier->created_at = $creee;
        $panier->save();

        $parMarchand = collect($proposition->retenues())->groupBy(fn ($ligne) => $ligne->choix->marchand_id);
        foreach ($parMarchand as $marchandId => $lignes) {
            $marchand = Marchand::with('user')->find($marchandId);
            $articles = $lignes->mapWithKeys(fn ($l) => [$l->choix->id => $l->quantite])->all();
            $commande = PriseDeCommande::creer($marchand, PriseDeCommande::lignes($marchand, $articles, []), $client, null, $panier);

            // Ama a déjà préparé le riz ; Abla prépare ; les autres viennent de recevoir la commande.
            $statut = match ($marchand->user->telephone) {
                '91000001' => StatutCommande::Prete,
                '91000003' => StatutCommande::EnPreparation,
                default => StatutCommande::Nouvelle,
            };
            $commande->forceFill([
                'statut' => $statut,
                'acceptee_le' => $statut === StatutCommande::Nouvelle ? null : $creee->copy()->addMinutes(8),
                'prete_le' => $statut === StatutCommande::Prete ? $creee->copy()->addMinutes(25) : null,
                'total_final' => $statut === StatutCommande::Prete ? $commande->total_estime : null,
                'limite_retrait' => $creee->copy()->addHours(48),
                'created_at' => $creee,
            ])->save();

            $marchand->user->notify(new NouvelleCommande($commande));
            Sms::envoyer($marchand->user->telephone, MessagesSms::nouvelleCommande($commande), 'nouvelle_commande');
            if ($statut === StatutCommande::Prete) {
                Sms::envoyer($commande->client_telephone, MessagesSms::commandePrete($commande->load(['marchand', 'panier'])), 'commande_prete');
            }
        }
    }

    /** Commande non retirée qui expire dans quelques heures : alerte au marchand et au client. */
    private function commandeBientotExpiree(): void
    {
        $fati = $this->marchand('91000002');
        if (! $fati) {
            return;
        }
        $creee = now()->subHours(44);
        $commande = $this->commande($fati, 'KYK-FAT345', 'Kodjovi ATTIOGBE', '93221100', [['Tomate fraîche', 2], ['Gombo', 1]], $creee, StatutCommande::Nouvelle);
        $fati->user->notify(new NouvelleCommande($commande));
    }

    /** Un client qui ne vient jamais : deux commandes expirées, un signalement ; un numéro déjà bloqué. */
    private function signalements(): void
    {
        $fati = $this->marchand('91000002');
        if (! $fati) {
            return;
        }
        $premiere = $this->commande($fati, null, 'Komi', '93334455', [['Oignon', 2]], now()->subDays(6), StatutCommande::Expiree);
        $seconde = $this->commande($fati, null, 'Komi A.', '93334455', [['Piment frais', 3], ['Gombo', 2]], now()->subDays(3), StatutCommande::Expiree);

        $signalement = Signalement::create([
            'marchand_id' => $fati->id,
            'commande_id' => $seconde->id,
            'telephone' => '93334455',
            'motif' => 'absent',
            'details' => 'Deux commandes préparées cette semaine, jamais retirées. Le numéro ne répond pas.',
            'statut' => Signalement::OUVERT,
        ]);
        $signalement->created_at = now()->subDays(1);
        $signalement->save();
        $direction = User::where('role', 'direction')->get();
        foreach ($direction as $user) {
            $user->notify(new SignalementRecu($signalement->load('marchand')));
        }

        $bloque = NumeroBloque::create([
            'telephone' => '96001122',
            'motif' => 'Fausses commandes répétées chez trois marchands',
            'bloque_par' => $direction->first()?->id,
        ]);
        $bloque->created_at = now()->subDays(10);
        $bloque->save();
        unset($premiere);
    }

    /** Vues des vitrines et apparitions dans la recherche sur huit semaines (MAR-06). */
    private function visites(): void
    {
        $lignes = [];
        foreach (Marchand::actifs()->pluck('id') as $marchandId) {
            $attrait = mt_rand(2, 14);
            for ($jour = 55; $jour >= 0; $jour--) {
                $date = now()->subDays($jour);
                if ($date->isSunday()) {
                    continue;
                }
                $lignes[] = [
                    'marchand_id' => $marchandId,
                    'jour' => $date->toDateString(),
                    'vues' => mt_rand(0, $attrait),
                    'apparitions' => mt_rand($attrait, $attrait * 4),
                ];
            }
        }
        foreach (array_chunk($lignes, 300) as $paquet) {
            DB::table('visites_marchands')->insertOrIgnore($paquet);
        }
    }

    /** Recherches fréquentes (REC-08). */
    private function recherches(): void
    {
        $marche = Marche::courant()->id;
        foreach ([
            ['riz', 42, 6], ['huile', 31, 4], ['tomate', 25, 1], ['charbon', 19, 2], ['gari', 15, 1],
            ['poisson', 12, 2], ['pagne', 9, 2], ['ciment', 7, 1], ['igname', 6, 1], ['savon', 5, 1],
        ] as $i => [$terme, $nombre, $resultats]) {
            Recherche::updateOrCreate(['marche_id' => $marche, 'terme' => $terme], [
                'libelle' => $terme, 'nombre' => $nombre, 'resultats' => $resultats, 'derniere_le' => now()->subHours($i * 3 + 1),
            ]);
        }
    }

    private function marchand(string $telephone): ?Marchand
    {
        return User::where('telephone', $telephone)->first()?->marchand;
    }

    /** @param  list<array{0: string, 1: float}>  $lignes  désignation exacte de la vitrine et quantité */
    private function commande(Marchand $marchand, ?string $code, string $nom, string $telephone, array $lignes, Carbon $creee, StatutCommande $statut): Commande
    {
        $articles = [];
        foreach ($lignes as [$designation, $quantite]) {
            $article = Marchandise::where('marchand_id', $marchand->id)->where('designation', $designation)->first();
            if ($article) {
                $articles[$article->id] = $quantite;
            }
        }
        $client = ['client_nom' => $nom, 'client_telephone' => $telephone, 'client_whatsapp' => $telephone, 'client_quartier' => 'Didaouré', 'heure_passage' => 'Dans la matinée', 'note' => null];
        $commande = PriseDeCommande::creer($marchand, PriseDeCommande::lignes($marchand, $articles, []), $client, null);
        $commande->forceFill([
            'code' => $code ?? $commande->code,
            'statut' => $statut,
            'limite_retrait' => $creee->copy()->addHours(48),
            'expiree_le' => $statut === StatutCommande::Expiree ? $creee->copy()->addHours(48) : null,
            'created_at' => $creee,
        ])->save();

        return $commande;
    }
}
