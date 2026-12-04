@php
    $resultat = $proposition !== null || $choix->isNotEmpty();
    // Textes écrits par le panier proposé (Alpine), traduits ici.
    $textes = [
        'a' => __('à :distance'),
        'absent' => __('absent aujourd\'hui'),
        'le' => __('le :unite'),
        'moins' => __('Une unité de moins : :produit'),
        'plus' => __('Une unité de plus : :produit'),
        'vendeur' => __('Changer de vendeur (:n autre)'),
        'vendeurs' => __('Changer de vendeur (:n autres)'),
        'pour' => __('Vendeurs pour : :produit'),
        'reste' => __('Avec les :montant qui restent'),
        'ilReste' => __('Il reste :reste sur :budget'),
        'tout' => __('Tout le budget est utilisé'),
        'depasse' => __('Dépasse votre budget de :montant'),
    ];
@endphp
<x-layouts.public :titre="__('Assistant budget')" actif="budget" :recherche="false"
    :description="__('Indiquez votre budget et ce que vous voulez préparer : KIYèKOU compose un panier avec les prix du marché, sans dépasser votre budget.')">

    @unless ($resultat)
        <h1 class="text-[1.9rem] font-bold">{{ __('Mon budget, mon panier') }}</h1>
        <p class="mt-1 max-w-prose text-cendre">{{ __('Dites combien vous voulez dépenser et ce que vous voulez préparer : KIYèKOU choisit au marché les produits aux meilleurs prix, sans dépasser votre budget. Vous ajustez, puis vous commandez chez tous les marchands en une fois.') }}</p>
        <div class="mt-6">
            @include('assistant._formulaire')
        </div>
    @else
        <details class="surface mb-5 p-4" @if ($erreurs !== []) open @endif>
            <summary class="cursor-pointer font-semibold">{{ __('Changer le budget ou le plat') }}</summary>
            <div class="mt-4">@include('assistant._formulaire')</div>
        </details>
    @endunless

    @if ($choix->isNotEmpty())
        <h1 class="text-2xl font-bold">{{ __('Que voulez-vous préparer avec :budget ?', ['budget' => fcfa($budget)]) }}</h1>
        <p class="text-cendre">{{ __('Plusieurs plats correspondent à « :q ».', ['q' => $q]) }}</p>
        <ul class="mt-4 grid gap-2">
            @foreach ($choix as $p)
                <li>
                    <a href="{{ route('assistant', ['budget' => $budget, 'plat' => $p->slug] + request()->only(['preference', 'lat', 'lng', 'personnes'])) }}" class="surface flex items-center gap-3 p-4 hover:border-teinture">
                        <span class="text-3xl" aria-hidden="true">{{ $p->pictogramme }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold">{{ $p->nom }}</span>
                            @if ($p->description)<span class="block text-sm text-cendre">{{ $p->description }}</span>@endif
                        </span>
                        <x-icone nom="fleche-droite" />
                    </a>
                </li>
            @endforeach
        </ul>
        <a href="{{ route('assistant', ['budget' => $budget, 'q' => $q, 'produit' => 1] + request()->only(['preference', 'lat', 'lng'])) }}" class="btn btn-contour mt-3 w-full">{{ __('Seulement « :q »', ['q' => $q]) }}</a>
    @endif

    @if ($proposition)
        @php($p = $proposition)
        <p class="text-cendre">{{ $p->plat ? __('Pour préparer') : __('Pour acheter') }}</p>
        <h1 class="text-[1.9rem] font-bold">{{ __(':titre avec :budget', ['titre' => $p->titre(), 'budget' => fcfa($p->budget)]) }}</h1>
        @if ($p->plat && $p->personnes)
            <p class="font-semibold">{{ trans_choice('Pour :n personne|Pour :n personnes', $p->personnes, ['n' => $p->personnes]) }}</p>
        @endif

        @if (! $p->suffisant)
            <div class="mt-4 rounded-2xl bg-piment-pale p-4" role="status">
                <p class="flex items-center gap-2 font-semibold text-piment"><x-icone nom="alerte" :taille="20" /> {{ __(':budget ne suffit pas pour l\'essentiel.', ['budget' => fcfa($p->budget)]) }}</p>
                <p class="mt-1">@if ($p->plat){{ traduire_html('Aux prix affichés aujourd\'hui, il faut au moins :minimum pour :plat.', ['minimum' => html('<strong class="prix">'.e(fcfa($p->budgetMinimum)).'</strong>'), 'plat' => mb_strtolower($p->plat->nom)]) }}@else{{ traduire_html('Aux prix affichés aujourd\'hui, il faut au moins :minimum.', ['minimum' => html('<strong class="prix">'.e(fcfa($p->budgetMinimum)).'</strong>')]) }}@endif</p>
                <a href="{{ route('assistant', ['budget' => $p->budgetMinimum, 'plat' => $p->plat?->slug, 'q' => $p->plat ? null : $p->produit, 'produit' => $p->plat ? null : 1, 'personnes' => $p->plat ? $p->personnes : null] + request()->only(['preference', 'lat', 'lng'])) }}"
                    class="btn btn-primaire mt-3">{{ __('Composer avec :budget', ['budget' => fcfa($p->budgetMinimum)]) }}</a>
            </div>
            <h2 class="mt-6 text-lg font-bold">{{ __('Le minimum à acheter') }}</h2>
            <ul class="surface mt-2 divide-y divide-trait">
                @foreach ($p->retenues() as $ligne)
                    <li class="flex items-start justify-between gap-3 px-4 py-3">
                        <span class="min-w-0">
                            <span class="block font-medium">{{ __(':quantite de :produit', ['quantite' => qte_unite($ligne->quantite, $ligne->choix->unite->nom), 'produit' => mb_strtolower($ligne->choix->designation)]) }}</span>
                            <span class="block text-sm text-cendre">{{ $ligne->choix->marchand->nom_commercial }}</span>
                        </span>
                        <span class="prix">{{ fcfa($ligne->montant()) }}</span>
                    </li>
                @endforeach
            </ul>
        @elseif ($p->lignes === [])
            <div class="mt-4 rounded-2xl bg-voile p-5">
                <p class="font-semibold">{{ $p->plat ? __('Aucun marchand n\'affiche ces produits avec un prix à jour.') : __('Aucun marchand n\'affiche « :produit » avec un prix à jour.', ['produit' => $p->produit]) }}</p>
                <p class="mt-1">{{ __('L\'assistant n\'utilise que les prix confirmés depuis moins de :jours jours. Cherchez le produit dans la recherche : vous pourrez le commander par liste libre.', ['jours' => $delaiPrix]) }}</p>
                <a href="{{ route('recherche', ['q' => $p->produit ?? $p->plat?->nom]) }}" class="btn btn-contour mt-3">{{ __('Chercher au marché') }}</a>
            </div>
        @else
            <div x-data="{ t: @js($textes) }">
            <section class="mt-5 pb-36" aria-labelledby="titre-panier-propose" x-data="assistant(@js($p->pourEcran()))">
                <h2 id="titre-panier-propose" class="sr-only">{{ __('Panier proposé') }}</h2>
                <p class="text-cendre">
                    <span x-show="marchands <= 1">{{ traduire_html('Les meilleurs prix du marché aujourd\'hui, chez :n marchand.', ['n' => html('<span x-text="marchands"></span>')]) }}</span>
                    <span x-show="marchands > 1">{{ traduire_html('Les meilleurs prix du marché aujourd\'hui, chez :n marchands.', ['n' => html('<span x-text="marchands"></span>')]) }}</span>
                    {{ __('Ajustez les quantités, changez de vendeur ou retirez un article.') }}
                </p>

                <ul class="mt-4 grid gap-3">
                    <template x-for="l in retenues" :key="l.cle">
                        <li class="surface p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-cendre">
                                        <span x-text="l.libelle"></span>
                                        <span x-show="!l.essentiel" class="badge badge-cendre ml-1">{{ __('Facultatif') }}</span>
                                    </p>
                                    <p class="font-semibold leading-snug" x-text="offre(l).designation"></p>
                                </div>
                                <p class="flex-none text-right">
                                    <span class="prix block text-xl" x-text="fcfa(montant(l))"></span>
                                    <span class="text-sm text-cendre" x-text="fcfa(offre(l).prix) + ' ' + t.le.replace(':unite', offre(l).unite)"></span>
                                </p>
                            </div>
                            <p class="mt-1 text-sm">
                                <a :href="offre(l).vitrine" class="font-medium text-teinture underline underline-offset-2" x-text="offre(l).marchand"></a>
                                <span class="block text-cendre" x-text="[offre(l).emplacement, offre(l).distance ? t.a.replace(':distance', offre(l).distance) : null, offre(l).present === false ? t.absent : null].filter(Boolean).join(', ')"></span>
                            </p>
                            <div class="mt-3 flex items-center gap-2">
                                <button type="button" class="btn btn-contour h-11 w-11 flex-none p-0" @click="moins(l)" :disabled="l.quantite <= l.pas + 0.001"
                                    :aria-label="t.moins.replace(':produit', l.libelle)"><x-icone nom="moins" /></button>
                                <span class="min-w-[6.5rem] text-center font-semibold" x-text="qteUnite(l.quantite, offre(l).unite)" aria-live="polite"></span>
                                <button type="button" class="btn btn-contour h-11 w-11 flex-none p-0" @click="plus(l)"
                                    :aria-label="t.plus.replace(':produit', l.libelle)"><x-icone nom="plus" /></button>
                            </div>
                            <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm">
                                <button type="button" x-show="l.offres.length > 1" @click="l.ouvert = !l.ouvert" class="font-semibold text-teinture underline underline-offset-2"
                                    :aria-expanded="l.ouvert ? 'true' : 'false'" x-text="(l.offres.length > 2 ? t.vendeurs : t.vendeur).replace(':n', l.offres.length - 1)"></button>
                                <button type="button" @click="retirer(l)" class="font-semibold text-piment underline underline-offset-2">{{ __('Retirer') }}</button>
                            </div>
                            <fieldset x-show="l.ouvert" x-cloak class="mt-3 grid gap-2">
                                <legend class="sr-only" x-text="t.pour.replace(':produit', l.libelle)"></legend>
                                <template x-for="o in l.offres" :key="o.id">
                                    <label class="case items-start py-3">
                                        <input type="radio" class="mt-1" :name="'offre-' + l.cle" :value="o.id" :checked="o.id === l.choisi" @change="choisir(l, o.id)">
                                        <span class="min-w-0 flex-1">
                                            <span class="block font-medium" x-text="o.designation"></span>
                                            <span class="block text-sm text-cendre" x-text="[o.marchand, o.distance ? t.a.replace(':distance', o.distance) : null, o.present === false ? t.absent : null].filter(Boolean).join(', ')"></span>
                                        </span>
                                        <span class="flex-none text-right">
                                            <span class="prix block" x-text="fcfa(o.prix)"></span>
                                            <span class="text-xs text-cendre" x-text="t.le.replace(':unite', o.unite)"></span>
                                        </span>
                                    </label>
                                </template>
                            </fieldset>
                        </li>
                    </template>
                </ul>

                <template x-if="suggestions.length > 0">
                    <section class="mt-5 rounded-2xl bg-mais-pale p-4" aria-labelledby="titre-reste">
                        <h3 id="titre-reste" class="font-semibold" x-text="t.reste.replace(':montant', fcfa(reste))"></h3>
                        <ul class="mt-2 flex flex-wrap gap-2">
                            <template x-for="s in suggestions" :key="s.l.cle + s.type">
                                <li>
                                    <button type="button" class="puce bg-white" @click="appliquer(s)">
                                        <x-icone nom="plus" :taille="16" /><span x-text="s.texte"></span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </section>
                </template>

                <template x-if="retirees.length > 0">
                    <section class="mt-5" aria-labelledby="titre-retires">
                        <h3 id="titre-retires" class="font-semibold">{{ __('Pas dans le panier') }}</h3>
                        <ul class="surface mt-2 divide-y divide-trait">
                            <template x-for="l in retirees" :key="l.cle">
                                <li class="flex items-center justify-between gap-3 px-4 py-3">
                                    <span class="min-w-0">
                                        <span class="block font-medium" x-text="l.libelle"></span>
                                        <span class="block text-sm text-cendre" x-text="offre(l).designation + ', ' + fcfa(Math.round(offre(l).prix * l.minimum))"></span>
                                    </span>
                                    <button type="button" class="btn btn-contour btn-sm flex-none" @click="remettre(l)">{{ __('Ajouter') }}</button>
                                </li>
                            </template>
                        </ul>
                    </section>
                </template>

                @if ($p->manquants !== [])
                    <section class="mt-5 rounded-2xl bg-voile p-4" aria-labelledby="titre-manquants">
                        <h3 id="titre-manquants" class="font-semibold">{{ __('Pas trouvé au marché aujourd\'hui') }}</h3>
                        <p class="mt-1">
                            {{ collect($p->manquants)->map(fn ($m) => mb_strtolower($m['libelle']).($m['essentiel'] ? '' : ' '.__('(facultatif)')))->implode(', ') }}.
                            {{ __('Aucun marchand ne l\'affiche avec un prix confirmé depuis moins de :jours jours : demandez-le en liste libre à l\'un des marchands du panier.', ['jours' => $delaiPrix]) }}
                        </p>
                    </section>
                @endif

                <p class="mt-5 text-sm text-cendre">{{ __('Prix affichés par les marchands et confirmés depuis moins de :jours jours. Vous payez chaque marchand au retrait.', ['jours' => $delaiPrix]) }}</p>

                <form id="form-assistant" method="post" action="{{ route('assistant.commander') }}">
                    @csrf
                    <input type="hidden" name="budget" value="{{ $p->budget }}">
                    <input type="hidden" name="plat_id" value="{{ $p->plat?->id }}">
                    <template x-for="a in articles" :key="a.id">
                        <input type="hidden" :name="'articles[' + a.id + ']'" :value="a.quantite">
                    </template>
                </form>

                <div class="fixed inset-x-0 bottom-0 z-40 border-t border-trait bg-white px-4 pb-[calc(0.75rem+env(safe-area-inset-bottom))] pt-3">
                    <div class="mx-auto flex max-w-3xl items-center gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="prix text-xl leading-tight" x-text="fcfa(total)"></p>
                            <p class="text-sm" :class="reste < 0 ? 'font-semibold text-piment' : 'text-cendre'"
                                x-text="reste > 0 ? t.ilReste.replace(':reste', fcfa(reste)).replace(':budget', fcfa(budget)) : (reste === 0 ? t.tout : t.depasse.replace(':montant', fcfa(-reste)))"></p>
                        </div>
                        <button form="form-assistant" class="btn btn-mais flex-none" :disabled="retenues.length === 0">{{ __('Commander ce panier') }}</button>
                    </div>
                </div>
            </section>
            </div>
        @endif
    @endif
</x-layouts.public>
