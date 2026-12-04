<x-layouts.public :titre="$categorie->nom" actif="categories" :retour="route('categories.index')">
    <div class="flex items-center gap-3">
        <span class="text-4xl" aria-hidden="true">{{ $categorie->pictogramme ?? $categorie->parent?->pictogramme }}</span>
        <div>
            <h1 class="text-3xl font-bold">{{ $categorie->nom }}</h1>
            <p class="text-cendre">{{ trans_choice(':n marchand|:n marchands', $total, ['n' => $total]) }}@if ($categorie->premiere_necessite), {{ __('produits de première nécessité') }}@endif</p>
        </div>
    </div>

    <ul class="-mx-4 mt-4 flex gap-2 overflow-x-auto px-4">
        @php($present = request()->boolean('present'))
        <li>
            <a href="{{ request()->fullUrlWithQuery(['present' => $present ? null : 1]) }}" aria-pressed="{{ $present ? 'true' : 'false' }}"
                @class(['puce', 'bg-feuille text-white' => $present])>
                <span @class(['h-2 w-2 rounded-full', 'bg-white' => $present, 'bg-feuille' => ! $present]) aria-hidden="true"></span>{{ __('Présents aujourd\'hui') }}
            </a>
        </li>
        @foreach ($categorie->enfants as $enfant)
            <li><a href="{{ route('categories.show', $enfant) }}" class="puce">{{ $enfant->nom }}</a></li>
        @endforeach
    </ul>

    <details class="surface mt-4 p-4" @if (request()->hasAny(['secteur', 'type', 'zone'])) open @endif>
        <summary class="cursor-pointer font-semibold">{{ __('Filtrer par secteur, type ou zone') }}</summary>
        <form method="get" class="mt-3 grid gap-3 sm:grid-cols-3">
            <div>
                <label for="f-secteur" class="etiquette">{{ __('Secteur') }}</label>
                <select id="f-secteur" name="secteur" class="champ">
                    <option value="">{{ __('Tous') }}</option>
                    @foreach ($secteurs as $s)<option value="{{ $s->id }}" @selected(request('secteur') == $s->id)>{{ $s->nom }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="f-type" class="etiquette">{{ __('Type') }}</label>
                <select id="f-type" name="type" class="champ">
                    <option value="">{{ __('Tous') }}</option>
                    <optgroup label="{{ __('Mode de vente') }}">
                        @foreach ($typesVente as $t)<option value="{{ $t->id }}" @selected(request('type') == $t->id)>{{ $t->nom }}</option>@endforeach
                    </optgroup>
                    <optgroup label="{{ __('Statut') }}">
                        @foreach ($typesStatut as $t)<option value="{{ $t->id }}" @selected(request('type') == $t->id)>{{ $t->nom }}</option>@endforeach
                    </optgroup>
                </select>
            </div>
            <div>
                <label for="f-zone" class="etiquette">{{ __('Zone du marché') }}</label>
                <select id="f-zone" name="zone" class="champ">
                    <option value="">{{ __('Toutes') }}</option>
                    @foreach ($zones as $z)<option value="{{ $z->id }}" @selected(request('zone') == $z->id)>{{ $z->nom }}</option>@endforeach
                </select>
            </div>
            <div class="flex gap-2 sm:col-span-3">
                <button class="btn btn-primaire">{{ __('Filtrer') }}</button>
                <a href="{{ route('categories.show', $categorie) }}" class="btn btn-contour">{{ __('Tout afficher') }}</a>
            </div>
        </form>
    </details>

    @forelse ($groupes as $groupe)
        <section class="mt-6" aria-labelledby="groupe-{{ $groupe['installation']->value }}">
            <h2 id="groupe-{{ $groupe['installation']->value }}" class="text-lg font-bold">
                {{ $groupe['installation']->pluriel() }}
                <span class="font-sans text-base font-normal text-cendre">({{ $groupe['marchands']->count() }})</span>
            </h2>
            <ul class="mt-2 grid gap-2">
                @foreach ($groupe['marchands'] as $marchand)
                    <li><x-carte-marchand :marchand="$marchand" /></li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="mt-6 rounded-2xl bg-voile p-5">{{ __('Aucun marchand ne correspond à ces filtres.') }} <a class="lien" href="{{ route('categories.show', $categorie) }}">{{ __('Tout afficher') }}</a></p>
    @endforelse

    @if ($marchandises->isNotEmpty())
        <section class="mt-8" aria-labelledby="titre-moins-cher">
            <h2 id="titre-moins-cher" class="text-lg font-bold">{{ __('Les prix les plus bas du rayon') }}</h2>
            <ul class="mt-2 grid gap-2">
                @foreach ($marchandises as $marchandise)
                    <x-offre :marchandise="$marchandise" />
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.public>
