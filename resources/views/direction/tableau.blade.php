<x-layouts.direction titre="Tableau de bord" actif="tableau">
    @php($partPpn = $totalActifs > 0 ? round($vendeursPpn / $totalActifs * 100) : 0)

    @if ($enAttente + $emplacementsAValider > 0)
        <a href="{{ route('direction.validations') }}" class="mb-5 flex items-center gap-3 rounded-2xl bg-mais p-4 font-semibold text-encre hover:bg-mais-fonce">
            <x-icone nom="validations" />
            <span class="flex-1">
                {{ $enAttente }} inscription{{ $enAttente > 1 ? 's' : '' }} et {{ $emplacementsAValider }} changement{{ $emplacementsAValider > 1 ? 's' : '' }} d'emplacement à valider
            </span>
            <x-icone nom="fleche-droite" />
        </a>
    @endif

    <section class="grid grid-cols-2 gap-3 md:grid-cols-4" aria-label="Recensement">
        <div class="surface p-4">
            <p class="text-sm text-cendre">Marchands actifs</p>
            <p class="font-titre text-3xl font-bold">{{ $totalActifs }}</p>
        </div>
        <div class="surface p-4">
            <p class="text-sm text-cendre">Revendeuses</p>
            <p class="font-titre text-3xl font-bold">{{ $revendeuses }}</p>
        </div>
        <div class="surface p-4">
            <p class="text-sm text-cendre">Revendeurs</p>
            <p class="font-titre text-3xl font-bold">{{ $revendeurs }}</p>
        </div>
        <div class="surface p-4">
            <p class="text-sm text-cendre">Vendent des produits de première nécessité</p>
            <p class="font-titre text-3xl font-bold">{{ $vendeursPpn }} <span class="text-lg font-semibold text-cendre">({{ $partPpn }} %)</span></p>
        </div>
    </section>

    <section class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-5" aria-label="Activité">
        <div class="rounded-2xl bg-voile p-4"><p class="text-sm text-cendre">Commandes du jour</p><p class="font-titre text-2xl font-bold">{{ $commandesJour }}</p></div>
        <div class="rounded-2xl bg-voile p-4"><p class="text-sm text-cendre">Commandes de la semaine</p><p class="font-titre text-2xl font-bold">{{ $commandesSemaine }}</p></div>
        <div class="rounded-2xl bg-voile p-4"><p class="text-sm text-cendre">Remises cette semaine</p><p class="font-titre text-2xl font-bold">{{ $livreesSemaine }}</p></div>
        <div class="rounded-2xl bg-voile p-4"><p class="text-sm text-cendre">Ventes déclarées du jour</p><p class="prix text-2xl">{{ fcfa($ventesJour) }}</p></div>
        <div class="rounded-2xl bg-voile p-4"><p class="text-sm text-cendre">Ventes déclarées de la semaine</p><p class="prix text-2xl">{{ fcfa($ventesSemaine) }}</p></div>
    </section>
    <p class="mt-2 text-sm text-cendre">Les ventes déclarées regroupent les commandes remises et les ventes sur place saisies par les marchands.</p>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        @include('partials.repartition', ['titre' => 'Par catégorie', 'lignes' => $parCategorie])
        <div class="grid gap-4">
            @include('partials.repartition', ['titre' => 'Par secteur', 'lignes' => $parSecteur])
            @include('partials.repartition', ['titre' => 'Par mode de vente', 'lignes' => $parVente])
            @include('partials.repartition', ['titre' => 'Par statut', 'lignes' => $parStatutType])
        </div>
        @include('partials.repartition', ['titre' => 'Par zone du marché', 'lignes' => $parZone])
        @include('partials.repartition', ['titre' => 'Par type de point de vente', 'lignes' => $parInstallation])
    </div>

    <section class="surface mt-4 p-4" aria-labelledby="titre-statuts">
        <h2 id="titre-statuts" class="font-semibold">Fiches par statut</h2>
        <dl class="mt-2 grid grid-cols-2 gap-3 md:grid-cols-4">
            @foreach ($statuts as $libelle => $nombre)
                <div><dt class="text-sm text-cendre">{{ $libelle }}</dt><dd class="font-titre text-2xl font-bold">{{ $nombre }}</dd></div>
            @endforeach
        </dl>
        <a href="{{ route('direction.marchands.index') }}" class="lien mt-3 inline-block">Voir tous les marchands</a>
    </section>
</x-layouts.direction>
