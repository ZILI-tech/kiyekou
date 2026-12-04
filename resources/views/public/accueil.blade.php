<x-layouts.public actif="accueil" :recherche="false">
    {{-- Le marché d'abord : son nom comme une enseigne peinte, puis la question qu'on se pose en arrivant. --}}
    <section class="-mx-4 -mt-5 mb-6 overflow-hidden bg-teinture px-4 pb-6 pt-7 text-white">
        @if ($marche->photo)
            <img src="{{ photo_url($marche->photo) }}" alt="" class="mb-5 aspect-[16/7] w-full rounded-2xl object-cover">
        @endif
        <h1 class="font-titre text-[2.35rem] font-extrabold leading-[1.02] sm:text-5xl">{{ $marche->nom }}</h1>
        @php
            $ouverture = collect([
                $marche->jours_ouverture,
                $marche->horaires ? mb_strtolower(mb_substr($marche->horaires, 0, 1)).mb_substr($marche->horaires, 1) : null,
            ])->filter()->implode(', ');
            $infos = collect([$marche->ville, $ouverture])->filter()->implode('. ');
        @endphp
        @if ($infos !== '')
            <p class="mt-2 text-white/80">{{ $infos }}.</p>
        @endif

        <form action="{{ route('recherche') }}" method="get" role="search" class="mt-6">
            <label for="recherche-accueil" class="mb-2 block font-titre text-xl font-semibold">{{ __('Que cherchez-vous au marché ?') }}</label>
            <div class="flex gap-2">
                <x-saisie-recherche id="recherche-accueil" class="border-transparent" />
                <button class="btn btn-mais px-5" type="submit">{{ __('Chercher') }}</button>
            </div>
        </form>
    </section>

    {{-- Annonce de la direction montrée aux clients : fermeture, changement d'horaires (DIR-13). --}}
    @foreach ($annonces as $annonce)
        <section class="mb-6 flex gap-3 rounded-2xl border-2 border-piment/40 bg-piment-pale p-4" aria-labelledby="annonce-publique-{{ $annonce->id }}">
            <x-icone nom="annonce" class="mt-0.5 text-piment" />
            <div>
                <h2 id="annonce-publique-{{ $annonce->id }}" class="font-bold">{{ $annonce->titre }}</h2>
                <p class="whitespace-pre-line">{{ $annonce->texte }}</p>
            </div>
        </section>
    @endforeach

    {{-- Troisième porte de l'accueil : l'assistant budget (section 9 du cahier des charges). --}}
    @if ($plats->isNotEmpty())
        <section class="mb-8 rounded-2xl bg-mais-pale p-5" aria-labelledby="titre-budget">
            <h2 id="titre-budget" class="text-xl font-bold">{{ __('Préparer un repas avec mon budget') }}</h2>
            <p class="text-[0.95rem]">{{ __('Dites combien vous voulez dépenser : KIYèKOU compose le panier aux meilleurs prix du marché.') }}</p>
            <form method="get" action="{{ route('assistant') }}" class="mt-4 grid gap-4">
                <div class="flex items-center gap-2">
                    <label for="budget-accueil" class="sr-only">{{ __('Mon budget en francs CFA') }}</label>
                    <input id="budget-accueil" name="budget" type="text" inputmode="numeric" autocomplete="off" placeholder="1000"
                        class="champ prix h-14 max-w-[10rem] border-transparent text-[1.6rem]">
                    <span class="prix text-[1.6rem]" aria-hidden="true">F</span>
                </div>
                <fieldset>
                    <legend class="sr-only">{{ __('Pour préparer') }}</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($plats as $p)
                            <label class="puce cursor-pointer bg-white has-[:checked]:bg-teinture has-[:checked]:text-white has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-teinture">
                                <input type="radio" name="plat" value="{{ $p->slug }}" class="sr-only" @checked($loop->first)>
                                <span aria-hidden="true">{{ $p->pictogramme }}</span> {{ $p->nom }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div><button class="btn btn-primaire w-full sm:w-auto"><x-icone nom="budget" /> {{ __('Composer mon panier') }}</button></div>
            </form>
        </section>
    @endif

    @if ($premieresNecessites->isNotEmpty())
        <section class="mb-8" aria-labelledby="titre-ppn">
            <h2 id="titre-ppn" class="text-xl font-bold">{{ __('Premières nécessités') }}</h2>
            <p class="text-cendre">{{ __('Les produits de base et leur meilleur prix aujourd\'hui.') }}</p>
            <ul class="-mx-4 mt-3 flex gap-2 overflow-x-auto px-4 pb-1">
                @foreach ($premieresNecessites as $produit)
                    <li>
                        <a href="{{ route('recherche', ['q' => $produit['nom'], 'ppn' => 1]) }}" class="flex min-w-[8.5rem] flex-col rounded-2xl border-2 border-mais bg-mais-pale px-4 py-3 hover:bg-mais">
                            <span class="font-semibold">{{ $produit['nom'] }}</span>
                            <span class="text-sm text-cendre">{{ traduire_html('dès :prix', ['prix' => html('<span class="prix text-base text-encre">'.e(fcfa($produit['prix_min'])).'</span>')]) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="mb-8" aria-labelledby="titre-categories">
        <div class="flex items-baseline justify-between gap-3">
            <h2 id="titre-categories" class="text-xl font-bold">{{ __('Les rayons du marché') }}</h2>
            <a href="{{ route('plan') }}" class="lien text-sm">{{ __('Voir le plan') }}</a>
        </div>
        <ul class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
            @foreach ($categories as $categorie)
                <li>
                    <a href="{{ route('categories.show', $categorie) }}" class="surface flex h-full flex-col gap-2 p-4 hover:border-teinture">
                        <span class="text-3xl leading-none" aria-hidden="true">{{ $categorie->pictogramme }}</span>
                        <span class="font-semibold leading-snug">{{ $categorie->nom }}</span>
                        <span class="text-sm text-cendre">{{ trans_choice(':n marchand|:n marchands', $categorie->nombre_marchands, ['n' => $categorie->nombre_marchands]) }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="mb-8 grid grid-cols-2 gap-3 sm:grid-cols-4" aria-label="{{ __('Le marché en chiffres') }}">
        @foreach ([
            ['marchands', __('marchands inscrits')],
            ['revendeuses', __('revendeuses')],
            ['revendeurs', __('revendeurs')],
            ['marchandises', __('marchandises en vente')],
        ] as [$cle, $libelle])
            <div class="rounded-2xl bg-voile px-4 py-3">
                <p class="font-titre text-2xl font-bold">{{ number_format($chiffres[$cle], 0, ',', ' ') }}</p>
                <p class="text-sm text-cendre">{{ $libelle }}</p>
            </div>
        @endforeach
    </section>

    @if ($marche->presentation)
        <section class="mb-8 max-w-prose" aria-labelledby="titre-presentation">
            <h2 id="titre-presentation" class="text-xl font-bold">{{ __('Le marché') }}</h2>
            <p class="mt-2 whitespace-pre-line text-[1.05rem]">{{ $marche->presentation }}</p>
        </section>
    @endif

    <section class="rounded-2xl border-2 border-dashed border-trait p-5">
        <h2 class="text-xl font-bold">{{ __('Vous vendez au marché ?') }}</h2>
        <p class="mt-1 text-cendre">{{ __('Inscrivez-vous en quelques minutes : les clients trouveront votre étal, vos prix et pourront commander à l\'avance.') }}</p>
        <a href="{{ route('inscription.marchand') }}" class="btn btn-primaire mt-4">{{ __('M\'inscrire comme marchand') }}</a>
    </section>
</x-layouts.public>
