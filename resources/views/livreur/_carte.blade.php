{{-- Une livraison dans la liste du livreur. --}}
@php
    $actives = $livraison->commandesActives();
    $pretes = $actives->filter(fn ($c) => in_array($c->statut->value, ['prete', 'livree'], true))->count();
    $recuperees = $actives->where('statut.value', 'livree')->count();
    $marchands = $actives->pluck('marchand.nom_commercial')->unique();
@endphp
<li class="surface p-4">
    <a href="{{ route('livreur.show', $livraison) }}" class="block">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-lg font-bold leading-tight">{{ $livraison->quartier?->nom }}</p>
                <p class="truncate text-cendre">{{ $livraison->adresse }}</p>
            </div>
            <span class="badge {{ $livraison->ton() }} flex-none">{{ $livraison->libelleStatut() }}</span>
        </div>
        <p class="mt-2 text-sm">
            {{ trans_choice('{1} 1 marchand|[2,*] :n marchands', $marchands->count(), ['n' => $marchands->count()]) }} : {{ $marchands->implode(', ') }}
        </p>
        <p class="mt-1 text-sm text-cendre">
            @if ($livraison->statut === 'a_prendre')
                {{ __(':pretes prête(s) sur :total', ['pretes' => $pretes, 'total' => $actives->count()]) }}
            @else
                {{ __(':recuperees récupérée(s) sur :total', ['recuperees' => $recuperees, 'total' => $actives->count()]) }}
            @endif
        </p>
        <p class="mt-2 flex flex-wrap gap-x-4 text-sm">
            <span>{{ __('Frais de livraison :') }} <strong class="prix">{{ fcfa($livraison->frais) }}</strong></span>
            <span>{{ __('À encaisser :') }} <strong class="prix">{{ fcfa($livraison->aEncaisser()) }}</strong></span>
        </p>
    </a>
    @if ($livraison->statut === 'a_prendre')
        <form method="post" action="{{ route('livreur.prendre', $livraison) }}" class="mt-3">
            @csrf
            <button class="btn btn-mais w-full">{{ __('Prendre cette livraison') }}</button>
        </form>
    @endif
</li>
