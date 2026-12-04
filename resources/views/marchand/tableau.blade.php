<x-layouts.marchand titre="Tableau de bord" actif="tableau">
    @php($ecart = $ventesJour - $memeJourSemainePassee)

    <section class="grid grid-cols-3 gap-2" aria-label="Commandes à traiter">
        @foreach ([
            [$nouvelles > 1 ? 'Nouvelles' : 'Nouvelle', $nouvelles, 'a-traiter', $nouvelles > 0],
            ['En préparation', $enPreparation, 'a-traiter', false],
            [$pretes > 1 ? 'Prêtes' : 'Prête', $pretes, 'pretes', false],
        ] as [$libelle, $nombre, $onglet, $urgent])
            <a href="{{ route('marchand.commandes.index', ['onglet' => $onglet]) }}"
                @class(['rounded-2xl p-3 text-center', 'bg-mais text-encre' => $urgent, 'surface' => ! $urgent])>
                <span class="block font-titre text-3xl font-bold leading-none">{{ $nombre }}</span>
                <span class="mt-1 block text-sm font-medium">{{ $libelle }}</span>
            </a>
        @endforeach
    </section>

    <div class="mt-3 grid grid-cols-2 gap-2">
        <a href="{{ route('marchand.scanner') }}" class="btn btn-primaire"><x-icone nom="scanner" /> Scanner</a>
        <a href="{{ route('marchand.ventes.index') }}#nouvelle-vente" class="btn btn-contour"><x-icone nom="plus" /> Vente sur place</a>
    </div>

    <section class="surface mt-5 p-5" aria-labelledby="titre-jour">
        <h2 id="titre-jour" class="text-sm font-semibold text-cendre">Ventes d'aujourd'hui</h2>
        <p class="prix mt-1 text-[2.6rem] leading-none">{{ fcfa($ventesJour) }}</p>
        <p class="mt-2 text-cendre">
            {{ $nombreJour }} {{ $nombreJour > 1 ? 'ventes' : 'vente' }}.
            @if ($memeJourSemainePassee > 0 || $ventesJour > 0)
                {{ $ecart >= 0 ? 'Plus' : 'Moins' }} que {{ now()->translatedFormat('l') }} dernier à la même heure :
                <span class="font-semibold text-encre">{{ $ecart >= 0 ? '+' : '−' }}{{ fcfa(abs($ecart)) }}</span>
            @endif
        </p>
    </section>

    <section class="mt-3 grid grid-cols-3 gap-2" aria-label="Cette semaine">
        <div class="surface p-3">
            <p class="text-sm text-cendre">Semaine</p>
            <p class="prix text-lg">{{ fcfa($ventesSemaine) }}</p>
        </div>
        <div class="surface p-3">
            <p class="text-sm text-cendre">Ventes</p>
            <p class="prix text-lg">{{ $nombreSemaine }}</p>
        </div>
        <div class="surface p-3">
            <p class="text-sm text-cendre">Panier moyen</p>
            <p class="prix text-lg">{{ fcfa($panierMoyen) }}</p>
        </div>
    </section>
    <p class="mt-2 text-right"><a class="lien text-sm" href="{{ route('marchand.statistiques') }}">Voir les statistiques</a></p>

    <section class="mt-5" aria-labelledby="titre-attente">
        <h2 id="titre-attente" class="text-lg font-bold">Commandes en cours</h2>
        @if ($dernieres->isEmpty())
            <p class="mt-2 rounded-2xl bg-white p-4 text-cendre">Aucune commande en cours. Les nouvelles commandes s'affichent ici avec une alerte sonore.</p>
        @else
            <ul class="mt-2 grid gap-2">
                @foreach ($dernieres as $commande)
                    <li>
                        <a href="{{ route('marchand.commandes.show', $commande->code) }}" class="surface flex items-center gap-3 p-3 hover:border-teinture">
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold">{{ $commande->client_nom }}</span>
                                <span class="block text-sm text-cendre">{{ $commande->code }}, {{ $commande->lignes_count }} article{{ $commande->lignes_count > 1 ? 's' : '' }}@if ($commande->heure_passage), {{ mb_strtolower($commande->heure_passage) }}@endif</span>
                            </span>
                            <span class="badge {{ $commande->statut->ton() }}">{{ $commande->statut->libelle() }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.marchand>
