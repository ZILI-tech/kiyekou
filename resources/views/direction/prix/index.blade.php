@use('App\Support\Courbe')
<x-layouts.direction titre="Prix de première nécessité" actif="prix">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <p class="max-w-prose text-cendre">Chaque jour, KIYèKOU relève les prix à jour des marchandises qui correspondent à chaque produit suivi. Par semaine : le prix moyen, et l'écart entre l'offre la moins chère et la plus chère.</p>
        <a href="{{ route('direction.prix.export') }}" class="btn btn-contour"><x-icone nom="export" :taille="20" /> Exporter pour Excel</a>
    </div>

    @php
        $actifs = $produits->where('actif', true);
    @endphp
    @if ($actifs->isEmpty())
        <div class="surface mt-5 p-6">
            <p class="font-semibold">Aucun produit suivi.</p>
            <p class="mt-1 text-cendre">Ajoutez ci-dessous les produits dont vous voulez suivre le prix : riz, huile, maïs…</p>
        </div>
    @else
        <div class="mt-5 grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
            @foreach ($actifs as $produit)
                @php
                    $serie = $series[$produit->id];
                    $derniere = $serie['derniere'];
                    $courbe = Courbe::semaines($serie['semaines']);
                    $variation = $serie['variation'];
                @endphp
                <section class="surface p-4" aria-labelledby="produit-{{ $produit->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 id="produit-{{ $produit->id }}" class="text-lg font-bold leading-tight">{{ $produit->nom }}</h2>
                            <p class="text-sm text-cendre">Prix moyen {{ $produit->reference() }}, sur {{ \App\Http\Controllers\Direction\PrixController::SEMAINES }} semaines</p>
                        </div>
                        @if ($derniere)
                            <div class="text-right">
                                <p class="prix text-2xl leading-none">{{ fcfa($derniere['moyenne']) }}</p>
                                @if ($variation !== null)
                                    <p class="mt-1 inline-flex items-center gap-1 text-sm">
                                        <span @class(['font-bold', 'text-piment' => $variation > 0, 'text-feuille' => $variation < 0, 'text-cendre' => $variation == 0]) aria-hidden="true">{{ $variation > 0 ? '▲' : ($variation < 0 ? '▼' : '=') }}</span>
                                        {{ $variation > 0 ? '+' : '' }}{{ number_format($variation, 1, ',', ' ') }} % en une semaine
                                    </p>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if ($courbe)
                        <p class="mt-2 text-sm">Semaine du {{ $derniere['debut']->translatedFormat('j F') }} : de {{ fcfa($derniere['min']) }} à {{ fcfa($derniere['max']) }}, {{ $derniere['offres'] }} offre{{ $derniere['offres'] > 1 ? 's' : '' }}.</p>
                        <div class="relative mt-3" x-data="courbePrix(@js($courbe['points']), {{ $courbe['largeur'] }})">
                            <svg viewBox="0 0 {{ $courbe['largeur'] }} {{ $courbe['hauteur'] }}" class="h-auto w-full touch-none select-none overflow-visible" role="img" tabindex="0"
                                aria-label="Prix moyen de {{ $produit->nom }} par semaine, de {{ fcfa($serie['semaines']->whereNotNull('moyenne')->min('moyenne')) }} à {{ fcfa($serie['semaines']->whereNotNull('moyenne')->max('moyenne')) }}. Détail dans le tableau qui suit."
                                @pointermove="survoler($event)" @pointerleave="actif = null" @focus="actif ??= dernier()" @blur="actif = null"
                                @keydown.left.prevent="deplacer(-1)" @keydown.right.prevent="deplacer(1)">
                                @foreach ($courbe['graduations'] as $g)
                                    <line x1="{{ $courbe['gauche'] }}" x2="{{ $courbe['droite'] }}" y1="{{ $g['y'] }}" y2="{{ $g['y'] }}" stroke="var(--color-trait)" stroke-width="1" vector-effect="non-scaling-stroke" />
                                    <text x="{{ $courbe['gauche'] - 6 }}" y="{{ $g['y'] + 4 }}" text-anchor="end" class="fill-cendre text-[10px] tabular-nums">{{ number_format($g['valeur'], 0, ',', ' ') }}</text>
                                @endforeach
                                @foreach ($courbe['bandes'] as $bande)
                                    <polygon points="{{ $bande }}" fill="var(--color-teinture)" fill-opacity="0.1" />
                                @endforeach
                                @foreach ($courbe['traits'] as $trait)
                                    <polyline points="{{ $trait }}" fill="none" stroke="var(--color-teinture)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                                @endforeach
                                <circle cx="{{ $courbe['fin']['x'] }}" cy="{{ $courbe['fin']['y'] }}" r="4" fill="var(--color-teinture)" stroke="white" stroke-width="2" />
                                <text x="{{ $courbe['gauche'] }}" y="{{ $courbe['hauteur'] - 4 }}" class="fill-cendre text-[10px]">{{ $courbe['points'][0]['semaine'] }}</text>
                                <text x="{{ $courbe['droite'] }}" y="{{ $courbe['hauteur'] - 4 }}" text-anchor="end" class="fill-cendre text-[10px]">{{ end($courbe['points'])['semaine'] }}</text>
                                <g x-show="actif !== null" x-cloak>
                                    <line :x1="point()?.x ?? 0" :x2="point()?.x ?? 0" y1="{{ 6 }}" y2="{{ $courbe['bas'] }}" stroke="var(--color-encre)" stroke-width="1" vector-effect="non-scaling-stroke" />
                                </g>
                            </svg>
                            <div x-show="actif !== null && point()" x-cloak class="pointer-events-none absolute top-0 z-10 rounded-xl border border-trait bg-white px-3 py-2 text-sm shadow-sm"
                                :style="position()">
                                <template x-if="point() && point().moyenne !== null">
                                    <div>
                                        <p class="prix text-base" x-text="fcfa(point().moyenne)"></p>
                                        <p class="text-cendre">de <span x-text="fcfa(point().min)"></span> à <span x-text="fcfa(point().max)"></span></p>
                                        <p class="text-cendre">semaine du <span x-text="point().semaine"></span></p>
                                    </div>
                                </template>
                                <template x-if="point() && point().moyenne === null">
                                    <p class="text-cendre">Pas de relevé la semaine du <span x-text="point().semaine"></span></p>
                                </template>
                            </div>
                        </div>
                        <details class="mt-3">
                            <summary class="lien cursor-pointer text-sm">Voir les chiffres</summary>
                            <table class="tableau mt-2 text-sm">
                                <thead><tr><th scope="col">Semaine du</th><th scope="col" class="text-right">Moyenne</th><th scope="col" class="text-right">Le plus bas</th><th scope="col" class="text-right">Le plus haut</th></tr></thead>
                                <tbody>
                                    @foreach ($serie['semaines']->reverse() as $s)
                                        <tr>
                                            <td>{{ $s['debut']->translatedFormat('j M') }}</td>
                                            @if ($s['moyenne'] === null)
                                                <td colspan="3" class="text-right text-cendre">pas de relevé</td>
                                            @else
                                                <td class="text-right tabular-nums">{{ fcfa($s['moyenne']) }}</td>
                                                <td class="text-right tabular-nums">{{ fcfa($s['min']) }}</td>
                                                <td class="text-right tabular-nums">{{ fcfa($s['max']) }}</td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </details>
                    @else
                        <p class="mt-3 rounded-xl bg-voile p-3 text-sm">Aucune offre à jour ne correspond à « {{ $produit->mot_cle }} » {{ $produit->reference() }}. Vérifiez le mot cherché, ou le poids des marchandises (un bol, un sachet) pour comparer au kilo.</p>
                    @endif
                </section>
            @endforeach
        </div>
    @endif

    <section class="mt-8" aria-labelledby="titre-produits">
        <h2 id="titre-produits" class="text-xl font-bold">Produits suivis</h2>
        <p class="max-w-prose text-cendre">Le mot cherché trouve les marchandises comme la recherche du site, synonymes compris. Comparer au kilo ou au litre réunit les sacs, les bols et les kilos.</p>
        @php
            $comparaisons = ['kg' => 'Au kilo', 'l' => 'Au litre'] + $unites->mapWithKeys(fn ($u) => ['u'.$u->id => 'Le '.$u->nom])->all();
        @endphp
        <div class="mt-3 grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="surface overflow-x-auto">
                <table class="tableau">
                    <thead><tr><th scope="col">Produit</th><th scope="col">Mot cherché</th><th scope="col">Prix comparés</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($produits as $produit)
                            <tr x-data="{ edition: {{ $modifie === $produit->id ? 'true' : 'false' }} }" @class(['text-cendre' => ! $produit->actif])>
                                <td colspan="4" class="p-0">
                                    <div x-show="! edition" class="grid grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_minmax(0,1fr)_auto] items-center gap-3 px-4 py-3">
                                        <span class="font-semibold">{{ $produit->nom }} @unless ($produit->actif)<span class="badge badge-cendre ml-1">Plus suivi</span>@endunless</span>
                                        <span>{{ $produit->mot_cle }}</span>
                                        <span>{{ ucfirst($produit->reference()) }}</span>
                                        <span class="flex flex-wrap justify-end gap-x-3 gap-y-1">
                                            <button type="button" class="lien text-sm" @click="edition = true">Modifier</button>
                                            <form method="post" action="{{ route('direction.prix.basculer', $produit) }}">
                                                @csrf
                                                <button class="text-sm font-semibold {{ $produit->actif ? 'text-piment' : 'text-feuille' }} underline underline-offset-2">{{ $produit->actif ? 'Ne plus suivre' : 'Suivre' }}</button>
                                            </form>
                                        </span>
                                    </div>
                                    <form x-show="edition" x-cloak method="post" action="{{ route('direction.prix.update', $produit) }}" class="grid gap-3 bg-voile px-4 py-3 sm:grid-cols-[1fr_1fr_1fr_auto] sm:items-end">
                                        @csrf @method('PUT')
                                        <div><label class="etiquette text-sm" for="nom-{{ $produit->id }}">Produit</label><input id="nom-{{ $produit->id }}" name="nom" class="champ" value="{{ $produit->nom }}" required maxlength="60"></div>
                                        <div><label class="etiquette text-sm" for="mot-{{ $produit->id }}">Mot cherché</label><input id="mot-{{ $produit->id }}" name="mot_cle" class="champ" value="{{ $produit->mot_cle }}" required maxlength="60"></div>
                                        <div>
                                            <label class="etiquette text-sm" for="comparaison-{{ $produit->id }}">Prix comparés</label>
                                            <select id="comparaison-{{ $produit->id }}" name="comparaison" class="champ">
                                                @foreach ($comparaisons as $cle => $libelle)
                                                    <option value="{{ $cle }}" @selected($cle === ($produit->base ?? 'u'.$produit->unite_id))>{{ $libelle }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="flex gap-2"><button class="btn btn-mais btn-sm">Enregistrer</button><button type="button" class="btn btn-contour btn-sm" @click="edition = false">Annuler</button></div>
                                        <input type="hidden" name="ordre" value="{{ $produit->ordre }}">
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <form method="post" action="{{ route('direction.prix.store') }}" class="surface grid content-start gap-3 self-start p-4">
                @csrf
                <h3 class="font-semibold">Suivre un produit</h3>
                <x-champ nom="nom" libelle="Produit" requis maxlength="60" placeholder="Riz local" />
                <x-champ nom="mot_cle" libelle="Mot cherché" requis maxlength="60" placeholder="riz" />
                <div>
                    <label for="comparaison" class="etiquette">Prix comparés</label>
                    <select id="comparaison" name="comparaison" class="champ">
                        @foreach ($comparaisons as $cle => $libelle)
                            <option value="{{ $cle }}" @selected(old('comparaison', 'kg') === $cle)>{{ $libelle }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-mais">Suivre ce produit</button>
            </form>
        </div>
    </section>
</x-layouts.direction>
