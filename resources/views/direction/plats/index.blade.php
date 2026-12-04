<x-layouts.direction titre="Fiches plats" actif="plats">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <p class="max-w-prose text-cendre">L'assistant budget compose les paniers à partir de ces fiches. Pour chaque ingrédient : le mot cherché dans les marchandises du marché, essentiel ou facultatif, sa part du budget et la quantité minimale.</p>
        <a href="{{ route('direction.plats.create') }}" class="btn btn-mais btn-sm"><x-icone nom="plus" :taille="18" /> Nouvelle fiche</a>
    </div>

    @if ($plats->isEmpty())
        <p class="mt-5 rounded-2xl bg-white p-5">Aucune fiche plat. Ajoutez les plats que les clients préparent le plus : riz sauce tomate, pâte et sauce, haricot…</p>
    @else
        <div class="surface mt-4 overflow-x-auto">
            <table class="tableau">
                <thead>
                    <tr>
                        <th scope="col" class="min-w-60">Plat</th>
                        <th scope="col">Ingrédients</th>
                        <th scope="col" class="text-right">Budget minimum<br>aujourd'hui</th>
                        <th scope="col">Introuvables<br>au marché</th>
                        <th scope="col">État</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($plats as $plat)
                        @php($etat = $etats[$plat->id])
                        <tr @class(['opacity-60' => ! $plat->actif])>
                            <td>
                                <span aria-hidden="true">{{ $plat->pictogramme }}</span>
                                <a href="{{ route('direction.plats.edit', $plat) }}" class="font-semibold hover:underline">{{ $plat->nom }}</a>
                                @if ($plat->mots_cles)<span class="block text-sm text-cendre">Mots : {{ $plat->mots_cles }}</span>@endif
                            </td>
                            @php($essentiels = $plat->ingredients->where('essentiel', true)->count())
                            @php($facultatifs = $plat->ingredients->count() - $essentiels)
                            <td class="whitespace-nowrap text-sm">
                                {{ $essentiels }} essentiel{{ $essentiels > 1 ? 's' : '' }}<br>
                                {{ $facultatifs }} facultatif{{ $facultatifs > 1 ? 's' : '' }}
                            </td>
                            <td class="text-right"><span class="prix">{{ fcfa($etat['minimum']) }}</span></td>
                            <td class="text-sm">
                                @if ($etat['manquants']->isEmpty())
                                    <span class="text-feuille">Aucun</span>
                                @else
                                    <span @class(['font-semibold text-piment' => $etat['manquants']->contains('essentiel', true)])>
                                        {{ $etat['manquants']->map(fn ($m) => mb_strtolower($m['libelle']).($m['essentiel'] ? '' : ' (facultatif)'))->implode(', ') }}
                                    </span>
                                @endif
                            </td>
                            <td><span class="badge {{ $plat->actif ? 'badge-feuille' : 'badge-cendre' }}">{{ $plat->actif ? 'Proposé' : 'Désactivé' }}</span></td>
                            <td class="text-right">
                                <div class="flex flex-col items-end gap-1">
                                    <a href="{{ route('direction.plats.edit', $plat) }}" class="lien whitespace-nowrap text-sm">Modifier et essayer</a>
                                    <form method="post" action="{{ route('direction.plats.basculer', $plat) }}">
                                        @csrf
                                        <button class="text-sm font-semibold {{ $plat->actif ? 'text-piment' : 'text-feuille' }} underline underline-offset-2">{{ $plat->actif ? 'Désactiver' : 'Réactiver' }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-2 text-sm text-cendre">Un ingrédient essentiel introuvable empêche l'assistant de proposer ce plat au complet : vérifiez son mot-clé, ou ajoutez un synonyme.</p>
    @endif
</x-layouts.direction>
