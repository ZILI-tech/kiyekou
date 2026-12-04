<x-layouts.direction titre="Journal des actions" actif="journal">
    <form method="get" class="flex flex-wrap items-end gap-2">
        <div>
            <label for="j-action" class="etiquette">Type d'action</label>
            <select id="j-action" name="action" class="champ">
                <option value="">Toutes</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected(request('action') === $action)>{{ (new \App\Models\Journal(['action' => $action]))->libelleAction() }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn btn-primaire">Filtrer</button>
    </form>

    <div class="surface mt-4 overflow-x-auto">
        <table class="tableau">
            <thead><tr><th scope="col">Date</th><th scope="col">Action</th><th scope="col">Description</th><th scope="col">Par</th></tr></thead>
            <tbody>
                @forelse ($entrees as $entree)
                    <tr>
                        <td class="whitespace-nowrap text-sm">{{ $entree->created_at->translatedFormat('j M Y, H\hi') }}</td>
                        <td><span class="badge badge-teinture">{{ $entree->libelleAction() }}</span></td>
                        <td>
                            @if ($entree->objet_type === 'Marchand' && $entree->objet_id)
                                <a href="{{ route('direction.marchands.show', $entree->objet_id) }}" class="hover:underline">{{ $entree->description }}</a>
                            @else
                                {{ $entree->description }}
                            @endif
                        </td>
                        <td class="text-sm">{{ $entree->user?->nom_complet ?? 'Système' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-cendre">Aucune action enregistrée.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $entrees->links('partials.pagination') }}
</x-layouts.direction>
