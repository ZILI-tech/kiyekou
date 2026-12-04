<x-layouts.marchand titre="Tableau de bord" actif="tableau">
    @php($ecart = $ventesJour - $memeJourSemainePassee)

    @foreach ($annonces as $annonce)
        <x-annonce :annonce="$annonce" class="mb-3" />
    @endforeach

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

    @if ($prixAConfirmer > 0 || $alertesStock->isNotEmpty())
        <section class="mt-4 grid gap-2" aria-label="À faire">
            @if ($prixAConfirmer > 0)
                <a href="{{ route('marchand.marchandises.index') }}" class="flex items-center gap-3 rounded-2xl bg-mais-pale px-4 py-3 hover:bg-mais">
                    <x-icone nom="marchandises" />
                    <span class="flex-1">
                        <span class="block font-semibold">{{ $prixAConfirmer }} prix à confirmer</span>
                        <span class="block text-sm">Les clients les voient « à confirmer ». Vérifiez-les et enregistrez.</span>
                    </span>
                    <x-icone nom="fleche-droite" />
                </a>
            @endif
            @if ($alertesStock->isNotEmpty())
                <a href="{{ route('marchand.marchandises.index') }}" class="flex items-center gap-3 rounded-2xl bg-piment-pale px-4 py-3 text-encre hover:bg-[#f9d6d1]">
                    <x-icone nom="alerte" class="text-piment" />
                    <span class="flex-1">
                        <span class="block font-semibold text-piment">Stock à refaire</span>
                        <span class="block text-sm">
                            {{ $alertesStock->take(3)->map(fn ($m) => $m->disponible ? $m->designation.' ('.qte_unite($m->quantite, $m->unite->nom).')' : $m->designation.' (épuisée)')->implode(', ') }}@if ($alertesStock->count() > 3) et {{ $alertesStock->count() - 3 }} autre{{ $alertesStock->count() > 4 ? 's' : '' }}@endif
                        </span>
                    </span>
                    <x-icone nom="fleche-droite" />
                </a>
            @endif
        </section>
    @endif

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
    <section class="mt-6" aria-labelledby="titre-visibilite">
        <h2 id="titre-visibilite" class="text-lg font-bold">Votre vitrine cette semaine</h2>
        <div class="mt-2 grid grid-cols-2 gap-2">
            @foreach ([
                ['vues', 'vues_avant', 'Vues de la vitrine'],
                ['apparitions', 'apparitions_avant', 'Apparitions dans la recherche'],
            ] as [$cle, $avant, $libelle])
                <div class="surface p-3">
                    <p class="text-sm text-cendre">{{ $libelle }}</p>
                    <p class="font-titre text-2xl font-bold">{{ $visibilite[$cle] }}</p>
                    <p class="text-xs text-cendre">{{ $visibilite[$avant] }} la semaine dernière</p>
                </div>
            @endforeach
        </div>
        @if ($meilleures->isNotEmpty())
            <h3 class="mt-4 font-semibold">Vos meilleures ventes de la semaine</h3>
            <ol class="surface mt-2 divide-y divide-trait">
                @foreach ($meilleures as $ligne)
                    <li class="flex items-center justify-between gap-3 px-4 py-2.5">
                        <span class="min-w-0">
                            <span class="block truncate font-medium">{{ $ligne->marchandise->designation }}</span>
                            <span class="text-sm text-cendre">{{ qte_unite($ligne->quantite, $ligne->marchandise->unite->nom) }}</span>
                        </span>
                        <span class="prix">{{ fcfa($ligne->montant) }}</span>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
</x-layouts.marchand>
