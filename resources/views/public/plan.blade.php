<x-layouts.public :titre="__('Plan du marché')" actif="plan" :recherche="false">
    <x-slot:tete>@vite('resources/js/carte.js')</x-slot:tete>

    <h1 class="text-3xl font-bold">{{ __('Plan du marché') }}</h1>
    <p class="text-cendre">{{ traduire_html(':nombre marchands sur le plan. Touchez une pastille pour voir la fiche.', ['nombre' => html('<span id="nombre-points">…</span>')]) }}</p>

    <form id="filtres-plan" class="mt-4" onsubmit="return false">
        <label for="plan-categorie" class="etiquette">{{ __('Catégorie') }}</label>
        <select id="plan-categorie" name="categorie" class="champ">
            <option value="">{{ __('Toutes les catégories') }}</option>
            @foreach ($categories as $categorie)
                <option value="{{ $categorie->id }}">{{ $categorie->libelle() }}</option>
            @endforeach
        </select>
    </form>

    <div data-carte="plan" data-source="{{ route('plan.donnees') }}" data-filtres="#filtres-plan" data-compteur="#nombre-points"
        data-lat="{{ $marche->latitude }}" data-lng="{{ $marche->longitude }}" data-zoom="{{ $marche->zoom }}"
        class="mt-4 h-[65vh] min-h-[360px] w-full overflow-hidden rounded-2xl border border-trait bg-voile"
        role="application" aria-label="{{ __('Plan interactif du marché') }}"></div>
</x-layouts.public>
