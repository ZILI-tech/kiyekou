<x-layouts.livreur :titre="__('Mes livraisons')" actif="index">
    @if ($livreesAujourdhui->isNotEmpty())
        <p class="mb-4 rounded-2xl bg-feuille-pale px-4 py-3 text-feuille">
            {{ trans_choice('{1} Aujourd\'hui : 1 livraison faite, :frais de frais.|[2,*] Aujourd\'hui : :n livraisons faites, :frais de frais.', $livreesAujourdhui->count(), ['n' => $livreesAujourdhui->count(), 'frais' => fcfa($livreesAujourdhui->sum('frais'))]) }}
        </p>
    @endif

    <section aria-labelledby="titre-miennes">
        <h1 id="titre-miennes" class="text-2xl font-bold">{{ __('Mes livraisons') }}</h1>
        @if ($mesLivraisons->isEmpty())
            <p class="surface mt-2 p-4 text-cendre">{{ __('Aucune livraison en cours. Prenez-en une ci-dessous.') }}</p>
        @else
            <ul class="mt-2 grid gap-3">
                @foreach ($mesLivraisons as $livraison)
                    @include('livreur._carte')
                @endforeach
            </ul>
        @endif
    </section>

    <section class="mt-8" aria-labelledby="titre-a-prendre">
        <h2 id="titre-a-prendre" class="text-xl font-bold">{{ __('À prendre') }}</h2>
        @if ($aPrendre->isEmpty())
            <p class="surface mt-2 p-4 text-cendre">{{ __('Aucune livraison en attente. Vous serez prévenu à la prochaine.') }}</p>
        @else
            <ul class="mt-2 grid gap-3">
                @foreach ($aPrendre as $livraison)
                    @include('livreur._carte')
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.livreur>
