<x-layouts.direction titre="Marchands" actif="marchands">
    <form method="get" class="surface grid gap-3 p-4 md:grid-cols-4" aria-label="Filtrer les marchands">
        <div class="md:col-span-2">
            <label for="f-q" class="etiquette">Nom, téléphone</label>
            <input id="f-q" name="q" value="{{ request('q') }}" class="champ" placeholder="Boutique Abla, 91 00…">
        </div>
        <div>
            <label for="f-statut" class="etiquette">Statut de la fiche</label>
            <select id="f-statut" name="statut" class="champ">
                <option value="">Tous</option>
                @foreach ($statuts as $s)<option value="{{ $s->value }}" @selected(request('statut') === $s->value)>{{ $s->libelle() }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="f-categorie" class="etiquette">Catégorie</label>
            <select id="f-categorie" name="categorie" class="champ">
                <option value="">Toutes</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('categorie') == $c->id)>{{ $c->nom }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="f-secteur" class="etiquette">Secteur</label>
            <select id="f-secteur" name="secteur" class="champ">
                <option value="">Tous</option>
                @foreach ($secteurs as $s)<option value="{{ $s->id }}" @selected(request('secteur') == $s->id)>{{ $s->nom }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="f-type" class="etiquette">Type</label>
            <select id="f-type" name="type" class="champ">
                <option value="">Tous</option>
                @foreach ($types as $t)<option value="{{ $t->id }}" @selected(request('type') == $t->id)>{{ $t->nom }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="f-zone" class="etiquette">Zone</label>
            <select id="f-zone" name="zone" class="champ">
                <option value="">Toutes</option>
                @foreach ($zones as $z)<option value="{{ $z->id }}" @selected(request('zone') == $z->id)>{{ $z->nom }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="f-sexe" class="etiquette">Revendeuse ou revendeur</label>
            <select id="f-sexe" name="sexe" class="champ">
                <option value="">Tous</option>
                <option value="F" @selected(request('sexe') === 'F')>Revendeuses</option>
                <option value="M" @selected(request('sexe') === 'M')>Revendeurs</option>
            </select>
        </div>
        <div class="flex flex-wrap items-end gap-2 md:col-span-4">
            <button class="btn btn-primaire">Filtrer</button>
            <a href="{{ route('direction.marchands.index') }}" class="btn btn-contour">Effacer</a>
            <a href="{{ route('direction.marchands.export', request()->query()) }}" class="btn btn-contour ml-auto"><x-icone nom="export" :taille="18" /> Exporter pour Excel</a>
            <a href="{{ route('agent.marchands.create') }}" class="btn btn-mais"><x-icone nom="plus" :taille="18" /> Inscrire un marchand</a>
        </div>
    </form>

    <p class="mt-4 text-cendre">{{ $marchands->total() }} {{ $marchands->total() > 1 ? 'marchands' : 'marchand' }}</p>

    <div class="surface mt-2 overflow-x-auto">
        <table class="tableau">
            <thead>
                <tr>
                    <th scope="col">Marchand</th>
                    <th scope="col">Téléphone</th>
                    <th scope="col">Catégories</th>
                    <th scope="col">Emplacement</th>
                    <th scope="col" class="text-right">Articles</th>
                    <th scope="col">Statut</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($marchands as $m)
                    <tr>
                        <td>
                            <a href="{{ route('direction.marchands.show', $m) }}" class="lien">{{ $m->nom_commercial }}</a>
                            <span class="block text-sm text-cendre">{{ $m->user->nom_complet }}, {{ mb_strtolower($m->sexe->revendeur()) }}</span>
                        </td>
                        <td class="whitespace-nowrap">{{ tel($m->user->telephone) }}</td>
                        <td class="text-sm">{{ $m->categories->pluck('nom')->implode(', ') }}</td>
                        <td class="text-sm">{{ $m->installation->libelle() }}<span class="block text-cendre">{{ $m->emplacement() }}</span></td>
                        <td class="text-right tabular-nums">{{ $m->marchandises_count }}</td>
                        <td>
                            <span class="badge {{ $m->statut->ton() }}">{{ $m->statut->libelle() }}</span>
                            @if ($m->emplacement_a_valider)<span class="badge badge-mais mt-1">Emplacement à valider</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-6 text-center text-cendre">Aucun marchand ne correspond à ces filtres.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $marchands->links('partials.pagination') }}
</x-layouts.direction>
