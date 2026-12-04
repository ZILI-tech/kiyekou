<x-layouts.public :titre="__('Catégories')" actif="categories">
    <h1 class="text-3xl font-bold">{{ __('Catégories') }}</h1>
    <p class="mt-1 text-cendre">{{ __('Choisissez un rayon pour voir ses boutiques et ses étals.') }}</p>

    <ul class="mt-5 grid gap-3">
        @foreach ($categories as $categorie)
            <li>
                <a href="{{ route('categories.show', $categorie) }}" class="surface flex items-center gap-4 p-4 hover:border-teinture">
                    <span class="grid h-14 w-14 flex-none place-items-center rounded-2xl bg-voile text-3xl" aria-hidden="true">{{ $categorie->pictogramme }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center gap-2">
                            <span class="font-semibold">{{ $categorie->nom }}</span>
                            @if ($categorie->premiere_necessite)
                                <span class="badge badge-mais">{{ __('Première nécessité') }}</span>
                            @endif
                        </span>
                        @if ($categorie->enfants->isNotEmpty())
                            <span class="block truncate text-sm text-cendre">{{ $categorie->enfants->pluck('nom')->implode(', ') }}</span>
                        @endif
                    </span>
                    <span class="flex-none text-right text-sm text-cendre">
                        <span class="block font-titre text-lg font-bold text-encre">{{ $categorie->nombre_marchands }}</span>
                        {{ trans_choice('marchand|marchands', $categorie->nombre_marchands) }}
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
</x-layouts.public>
