@php($listes = \App\Http\Controllers\Direction\ReferentielController::LISTES)
<x-layouts.direction titre="Listes de classement" actif="listes">
    <nav class="flex flex-wrap gap-2" aria-label="Listes">
        @foreach ($listes as $cle => $l)
            <a href="{{ route('direction.listes.index', $cle) }}" @if ($cle === $liste) aria-current="page" @endif
                @class(['puce', 'bg-teinture text-white' => $cle === $liste])>{{ $l['titre'] }}</a>
        @endforeach
    </nav>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl font-bold">{{ $config['titre'] }}</h2>
        <a href="{{ route('direction.listes.create', $liste) }}" class="btn btn-mais btn-sm"><x-icone nom="plus" :taille="18" /> {{ $config['nouveau'] }}</a>
    </div>
    <p class="mt-1 text-cendre">Une valeur déjà utilisée ne se supprime pas : désactivez-la pour qu'elle ne soit plus proposée.</p>

    <div class="surface mt-3 overflow-x-auto">
        <table class="tableau">
            <thead>
                <tr>
                    <th scope="col">Nom</th>
                    @if ($liste === 'types')<th scope="col">Famille</th>@endif
                    @if ($liste === 'unites')<th scope="col">Abréviation</th><th scope="col">Équivaut à</th>@endif
                    @if ($liste === 'quartiers')<th scope="col" class="text-right">Frais</th>@endif
                    @if ($liste === 'categories')<th scope="col">Première nécessité</th>@endif
                    <th scope="col" class="text-right">Utilisée par</th>
                    <th scope="col">État</th>
                    <th scope="col"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($elements as $element)
                    <tr @class(['opacity-60' => ! $element->actif])>
                        <td>
                            @if ($liste === 'categories' && $element->parent_id)
                                <span class="pl-6 text-cendre" aria-hidden="true">↳</span>
                            @endif
                            @if ($liste === 'categories' && $element->pictogramme)<span aria-hidden="true">{{ $element->pictogramme }}</span>@endif
                            <span class="font-medium">{{ $element->nom }}</span>
                            @if ($element->description)<span class="block text-sm text-cendre @if ($liste === 'categories' && $element->parent_id) pl-6 @endif">{{ $element->description }}</span>@endif
                        </td>
                        @if ($liste === 'types')<td>{{ $element->famille->libelle() }}</td>@endif
                        @if ($liste === 'unites')<td>{{ $element->abreviation }}</td><td>{{ $element->equivalence() ?? '–' }}</td>@endif
                        @if ($liste === 'quartiers')<td class="text-right tabular-nums">{{ fcfa($element->frais) }}</td>@endif
                        @if ($liste === 'categories')<td>{{ $element->premiere_necessite ? 'Oui' : '' }}</td>@endif
                        <td class="text-right tabular-nums">
                            @php($n = $element->{$config['compte'].'_count'})
                            {{ $n }} {{ match ($config['compte']) { 'marchandises' => 'marchandise', 'livraisons' => 'livraison', default => 'marchand' } }}{{ $n > 1 ? 's' : '' }}
                        </td>
                        <td>
                            <span class="badge {{ $element->actif ? 'badge-feuille' : 'badge-cendre' }}">{{ $element->actif ? 'Active' : 'Désactivée' }}</span>
                        </td>
                        <td class="whitespace-nowrap text-right">
                            <a href="{{ route('direction.listes.edit', [$liste, $element->id]) }}" class="lien text-sm">Modifier</a>
                            <form method="post" action="{{ route('direction.listes.basculer', [$liste, $element->id]) }}" class="ml-3 inline">
                                @csrf
                                <button class="text-sm font-semibold {{ $element->actif ? 'text-piment' : 'text-feuille' }} underline underline-offset-2">{{ $element->actif ? 'Désactiver' : 'Réactiver' }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.direction>
