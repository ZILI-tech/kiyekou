<x-layouts.marchand :titre="__('Commandes')" actif="commandes">
    <nav class="grid grid-cols-3 gap-1 rounded-2xl bg-white p-1" aria-label="{{ __('Filtrer les commandes') }}">
        @foreach (['a-traiter' => __('À traiter'), 'pretes' => __('Prêtes'), 'terminees' => __('Terminées')] as $cle => $libelle)
            <a href="{{ route('marchand.commandes.index', ['onglet' => $cle]) }}" @if ($onglet === $cle) aria-current="page" @endif
                @class(['rounded-xl px-2 py-2.5 text-center text-sm font-semibold', 'bg-teinture text-white' => $onglet === $cle, 'text-cendre' => $onglet !== $cle])>
                {{ $libelle }} <span class="font-normal">({{ $compteurs[$cle] }})</span>
            </a>
        @endforeach
    </nav>

    @if ($commandes->isEmpty())
        <p class="mt-5 rounded-2xl bg-white p-5 text-cendre">
            @switch($onglet)
                @case('a-traiter') {{ __('Aucune commande à traiter. Vous serez prévenu par une alerte dès qu\'un client commande.') }} @break
                @case('pretes') {{ __('Aucune commande prête en attente de retrait.') }} @break
                @default {{ __('Aucune commande terminée pour l\'instant.') }}
            @endswitch
        </p>
    @else
        <ul class="mt-4 grid gap-2">
            @foreach ($commandes as $commande)
                <li>
                    <a href="{{ route('marchand.commandes.show', $commande->code) }}" class="surface block p-4 hover:border-teinture">
                        <span class="flex items-start justify-between gap-3">
                            <span class="min-w-0">
                                <span class="block font-semibold">{{ $commande->client_nom }}</span>
                                <span class="block text-sm text-cendre">{{ $commande->code }}, {{ $commande->created_at->diffForHumans() }}</span>
                            </span>
                            <span class="flex flex-wrap justify-end gap-1">
                                @if ($commande->estPayee())<span class="badge badge-feuille">{{ __('Payée') }}</span>@endif
                                <span class="badge {{ $commande->statut->ton() }}">{{ $commande->statut->libelle() }}</span>
                            </span>
                        </span>
                        <span class="mt-2 flex items-center justify-between gap-3 text-sm">
                            <span class="text-cendre">{{ trans_choice(':n article|:n articles', $commande->lignes_count, ['n' => $commande->lignes_count]) }}@if ($commande->heure_passage), {{ mb_strtolower(__($commande->heure_passage)) }}@endif</span>
                            <span class="prix text-base">{{ fcfa($commande->totalAffiche()) }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        {{ $commandes->links('partials.pagination') }}
    @endif
</x-layouts.marchand>
