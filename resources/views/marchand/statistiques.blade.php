@php
    $graphiques = [
        ['id' => 'jours', 'titre' => __('Ventes par jour, 7 derniers jours'), 'donnees' => $jours->values()],
        ['id' => 'semaines', 'titre' => __('Ventes par semaine, 8 dernières semaines'), 'donnees' => $semaines->values()],
    ];
    $motsVentes = ['une' => __(':n vente'), 'plusieurs' => __(':n ventes')];
@endphp
<x-layouts.marchand :titre="__('Statistiques')" actif="statistiques">
    <h1 class="text-2xl font-bold">{{ __('Statistiques') }}</h1>
    <p class="text-cendre">{{ __('Commandes remises et ventes sur place, en francs CFA.') }}</p>

    @foreach ($graphiques as $g)
        @php
            $donnees = $g['donnees'];
            $max = max(1, (int) $donnees->max('montant'));
            $dernier = $donnees->count() - 1;
        @endphp
        {{-- Une seule série, une seule couleur ; touchez une barre pour lire sa valeur. --}}
        <section class="surface mt-5 p-4" aria-labelledby="titre-{{ $g['id'] }}" x-data="{ i: {{ $dernier }}, d: @js($donnees), mots: @js($motsVentes) }">
            <h2 id="titre-{{ $g['id'] }}" class="font-semibold">{{ $g['titre'] }}</h2>
            <p class="mt-1 min-h-[3.25rem]" aria-live="polite">
                <span class="block text-sm text-cendre" x-text="d[i].libelle"></span>
                <span class="prix text-2xl" x-text="new Intl.NumberFormat('fr-FR').format(d[i].montant) + ' F'"></span>
                <span class="text-sm text-cendre" x-text="(d[i].nombre > 1 ? mots.plusieurs : mots.une).replace(':n', d[i].nombre)"></span>
            </p>

            <div class="relative mt-2">
                <p class="absolute -top-1 right-0 text-xs text-cendre">{{ __('max. :montant', ['montant' => fcfa($max)]) }}</p>
                <div class="flex h-40 items-end gap-1.5 border-b border-trait pt-4" role="group" aria-label="{{ $g['titre'] }}">
                    @foreach ($donnees as $n => $point)
                        <button type="button" @click="i = {{ $n }}" @mouseenter="i = {{ $n }}" @focus="i = {{ $n }}"
                            class="group flex h-full flex-1 items-end rounded-t-[4px] focus-visible:outline-offset-0"
                            aria-label="{{ $point['libelle'] }} : {{ fcfa($point['montant']) }}, {{ trans_choice(':n vente|:n ventes', $point['nombre'], ['n' => $point['nombre']]) }}">
                            <span class="block w-full rounded-t-[4px] transition-colors"
                                :class="i === {{ $n }} ? 'bg-mais' : 'bg-teinture group-hover:bg-teinture-fonce'"
                                style="height: {{ $point['montant'] > 0 ? max(2, round($point['montant'] / $max * 100, 1)) : 0 }}%"></span>
                        </button>
                    @endforeach
                </div>
                <div class="mt-1 flex gap-1.5 text-center text-[0.7rem] leading-tight text-cendre" aria-hidden="true">
                    @foreach ($donnees as $n => $point)
                        <span class="flex-1 truncate" :class="i === {{ $n }} && 'font-semibold text-encre'">{{ $point['court'] }}</span>
                    @endforeach
                </div>
            </div>

            <details class="mt-3">
                <summary class="cursor-pointer text-sm font-semibold text-teinture">{{ __('Voir les chiffres') }}</summary>
                <table class="tableau mt-2">
                    <thead><tr><th scope="col">{{ __('Période') }}</th><th scope="col" class="text-right">{{ __('Ventes') }}</th><th scope="col" class="text-right">{{ __('Montant') }}</th></tr></thead>
                    <tbody>
                        @foreach ($donnees as $point)
                            <tr><td>{{ $point['libelle'] }}</td><td class="text-right">{{ $point['nombre'] }}</td><td class="text-right">{{ fcfa($point['montant']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </section>
    @endforeach

    <section class="surface mt-5 p-4" aria-labelledby="titre-commandes-semaine">
        <h2 id="titre-commandes-semaine" class="font-semibold">{{ __('Cette semaine') }}</h2>
        <dl class="mt-2 grid grid-cols-3 gap-3 text-center">
            <div><dt class="text-sm text-cendre">{{ __('Commandes reçues') }}</dt><dd class="font-titre text-2xl font-bold">{{ $commandesRecues }}</dd></div>
            <div><dt class="text-sm text-cendre">{{ __('Remises') }}</dt><dd class="font-titre text-2xl font-bold">{{ $commandesLivrees }}</dd></div>
            <div><dt class="text-sm text-cendre">{{ __('Annulées ou expirées') }}</dt><dd class="font-titre text-2xl font-bold">{{ $commandesPerdues }}</dd></div>
        </dl>
        <dl class="mt-4 grid gap-1 border-t border-trait pt-3">
            <div class="flex justify-between"><dt>{{ __('Ventes par commande') }}</dt><dd class="prix">{{ fcfa($montantCommandes) }}</dd></div>
            <div class="flex justify-between"><dt>{{ __('Ventes sur place') }}</dt><dd class="prix">{{ fcfa($montantDirect) }}</dd></div>
        </dl>
    </section>
    <section class="surface mt-5 p-4" aria-labelledby="titre-meilleures">
        <h2 id="titre-meilleures" class="font-semibold">{{ __('Les plus vendues, 30 derniers jours') }}</h2>
        @if ($meilleures->isEmpty())
            <p class="mt-2 text-cendre">{{ __('Pas encore de vente de vos marchandises sur cette période.') }}</p>
        @else
            <table class="tableau mt-2">
                <thead><tr><th scope="col">{{ __('Marchandise') }}</th><th scope="col" class="text-right">{{ __('Quantité') }}</th><th scope="col" class="text-right">{{ __('Montant') }}</th></tr></thead>
                <tbody>
                    @foreach ($meilleures as $ligne)
                        <tr>
                            <td>{{ $ligne->marchandise->designation }}</td>
                            <td class="whitespace-nowrap text-right">{{ qte_unite($ligne->quantite, $ligne->marchandise->unite->nom) }}</td>
                            <td class="text-right"><span class="prix">{{ fcfa($ligne->montant) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="surface mt-5 p-4" aria-labelledby="titre-visibilite">
        <h2 id="titre-visibilite" class="font-semibold">{{ __('Visibilité de votre vitrine') }}</h2>
        <p class="mt-1 text-sm text-cendre">{{ __('Une vue : un client a ouvert votre vitrine. Une apparition : vous étiez dans les résultats d\'une recherche.') }}</p>
        <dl class="mt-3 grid grid-cols-2 gap-3">
            <div class="rounded-xl bg-fond p-3">
                <dt class="text-sm text-cendre">{{ __('Vues cette semaine') }}</dt>
                <dd><span class="font-titre text-2xl font-bold">{{ $visibilite['vues'] }}</span><span class="block text-xs text-cendre">{{ __(':n la semaine dernière', ['n' => $visibilite['vues_avant']]) }}</span></dd>
            </div>
            <div class="rounded-xl bg-fond p-3">
                <dt class="text-sm text-cendre">{{ __('Apparitions cette semaine') }}</dt>
                <dd><span class="font-titre text-2xl font-bold">{{ $visibilite['apparitions'] }}</span><span class="block text-xs text-cendre">{{ __(':n la semaine dernière', ['n' => $visibilite['apparitions_avant']]) }}</span></dd>
            </div>
        </dl>
        <table class="tableau mt-3">
            <thead><tr><th scope="col">{{ __('Jour') }}</th><th scope="col" class="text-right">{{ __('Vues') }}</th><th scope="col" class="text-right">{{ __('Apparitions') }}</th></tr></thead>
            <tbody>
                @foreach ($visites as $jour)
                    <tr><td>{{ $jour['libelle'] }}</td><td class="text-right">{{ $jour['vues'] }}</td><td class="text-right">{{ $jour['apparitions'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </section>
</x-layouts.marchand>
