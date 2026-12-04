<x-layouts.public :titre="__('Mes commandes')" actif="compte">
    <div class="flex items-start justify-between gap-3">
        <div>
            <h1 class="text-3xl font-bold">{{ __('Mes commandes') }}</h1>
            <p class="text-cendre">{{ $user->nom_complet }}, {{ tel($user->telephone) }}</p>
        </div>
        <form method="post" action="{{ route('deconnexion') }}">
            @csrf
            <button class="btn btn-contour btn-sm"><x-icone nom="sortie" :taille="18" /> {{ __('Déconnexion') }}</button>
        </form>
    </div>

    @if ($commandes->isEmpty())
        <div class="mt-6 rounded-2xl bg-voile p-5">
            <p class="font-semibold">{{ __('Vous n\'avez pas encore passé de commande.') }}</p>
            <p class="mt-1">{{ __('Cherchez un produit, choisissez un marchand et commandez : vous retirerez avec un QR code.') }}</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('categories.index') }}" class="btn btn-primaire">{{ __('Parcourir les catégories') }}</a>
                <a href="{{ route('assistant') }}" class="btn btn-contour"><x-icone nom="budget" /> {{ __('Composer un panier avec mon budget') }}</a>
            </div>
        </div>
    @else
        <ul class="mt-5 grid gap-2">
            @foreach ($commandes as $commande)
                <li>
                    <a href="{{ route('commande.suivi', $commande->code) }}" class="surface flex items-center gap-3 p-4 hover:border-teinture">
                        <span class="min-w-0 flex-1">
                            <span class="block font-titre text-lg font-bold">{{ $commande->code }}</span>
                            <span class="block truncate text-sm text-cendre">{{ __(':nom, le :date', ['nom' => $commande->marchand?->nom_commercial, 'date' => $commande->created_at->translatedFormat('j F à H\hi')]) }}</span>
                            @if ($commande->panier)<span class="block text-sm text-cendre">{{ __('Panier :code', ['code' => $commande->panier->code]) }}</span>@endif
                        </span>
                        <span class="text-right">
                            <span class="badge {{ $commande->statut->ton() }}">{{ $commande->statut->libelle() }}</span>
                            <span class="prix mt-1 block">{{ fcfa($commande->totalAffiche()) }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        {{ $commandes->links('partials.pagination') }}
    @endif
</x-layouts.public>
