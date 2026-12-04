@props(['marchandise', 'distance' => null])
{{-- Une marchandise trouvée : prix, vendeur, emplacement, bouton de commande (REC-05). --}}
@php($m = $marchandise->marchand)
<li class="surface p-4">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="font-semibold leading-snug">{{ $marchandise->designation }}</p>
            <a href="{{ route('vitrine', $m) }}" class="mt-0.5 block truncate text-sm text-teinture underline underline-offset-2">{{ $m->nom_commercial }}</a>
        </div>
        <p class="text-right">
            <span class="prix block text-xl">{{ fcfa($marchandise->prix) }}</span>
            <span class="text-sm text-cendre">{{ __('le :unite', ['unite' => $marchandise->unite->nom]) }}</span>
            @if ($reference = $marchandise->prixReferenceTexte())
                <span class="block text-sm font-semibold text-encre">{{ $reference }}</span>
            @endif
            @if ($marchandise->prixAConfirmer())
                <span class="badge badge-mais mt-1">{{ __('Prix à confirmer') }}</span>
            @endif
        </p>
    </div>
    <p class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-cendre">
        <span class="inline-flex items-center gap-1"><x-icone nom="plan" :taille="16" />{{ $m->emplacement() ?: __('Emplacement à préciser') }}</span>
        <span>{{ $m->installation->libelle() }}</span>
        @if ($distance !== null)
            <span class="font-semibold text-encre">{{ __('à :distance', ['distance' => \App\Support\Geo::lisible($distance)]) }}</span>
        @endif
        <x-presence :marchand="$m" />
    </p>
    @if ($m->repere)
        <p class="mt-1 text-sm text-cendre">{{ $m->repere }}</p>
    @endif
    <div class="mt-3 flex gap-2">
        <a href="{{ route('commande.creer', ['marchand' => $m, 'article' => $marchandise->id]) }}" class="btn btn-mais btn-sm flex-1">{{ __('Commander') }}</a>
        <a href="{{ $m->itineraireUrl() }}" class="btn btn-contour btn-sm" target="_blank" rel="noopener">
            <x-icone nom="itineraire" :taille="18" /> {{ __('Y aller') }}
        </a>
    </div>
</li>
