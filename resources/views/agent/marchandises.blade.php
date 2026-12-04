<x-layouts.terrain :titre="'Marchandises de '.$marchand->nom_commercial" actif="index" :retour="route('agent.index')">
    <h1 class="text-2xl font-bold">Marchandises de {{ $marchand->nom_commercial }}</h1>
    <p class="text-cendre">Saisissez avec le marchand ce qu'il vend et ses prix du jour.</p>

    <form method="post" action="{{ route('agent.marchandises.store', $marchand) }}" class="surface mt-5 grid gap-3 p-4">
        @csrf
        <h2 class="font-semibold">Ajouter une marchandise</h2>
        <x-champ nom="designation" libelle="Désignation" requis maxlength="120" placeholder="Riz local, tomate fraîche…" />
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="categorie_id" class="etiquette">Catégorie</label>
                <select id="categorie_id" name="categorie_id" class="champ" required>
                    @foreach ($categories as $categorie)
                        <optgroup label="{{ $categorie->libelle() }}">
                            <option value="{{ $categorie->id }}" @selected((int) old('categorie_id', $marchand->categories->first()?->id) === $categorie->id)>{{ $categorie->nom }}</option>
                            @foreach ($categorie->enfants as $enfant)
                                <option value="{{ $enfant->id }}" @selected((int) old('categorie_id', $marchand->categories->first()?->id) === $enfant->id)>{{ $categorie->nom }} : {{ $enfant->nom }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="unite_id" class="etiquette">Unité</label>
                <select id="unite_id" name="unite_id" class="champ" required>
                    @foreach ($unites as $unite)
                        <option value="{{ $unite->id }}" @selected((int) old('unite_id') === $unite->id)>{{ $unite->nom }}</option>
                    @endforeach
                </select>
            </div>
            <x-champ nom="prix" libelle="Prix (F CFA)" type="number" requis min="1" step="1" inputmode="numeric" />
            <x-champ nom="quantite" libelle="Quantité en stock" type="number" :requis="$marchand->installation->avecStock()" min="0" step="any" inputmode="decimal" />
        </div>
        <button class="btn btn-mais">Ajouter</button>
    </form>

    <h2 class="mt-6 text-lg font-bold">Déjà saisies ({{ $marchandises->count() }})</h2>
    @if ($marchandises->isEmpty())
        <p class="mt-2 rounded-2xl bg-white p-4 text-cendre">Aucune marchandise pour l'instant.</p>
    @else
        <ul class="surface mt-2 divide-y divide-trait">
            @foreach ($marchandises as $m)
                <li class="flex items-center gap-3 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ $m->designation }}</p>
                        <p class="text-sm text-cendre">{{ $m->categorie->nom }}@if ($m->quantite !== null), {{ qte($m->quantite) }} en stock @endif</p>
                    </div>
                    <p class="text-right"><span class="prix block">{{ fcfa($m->prix) }}</span><span class="text-sm text-cendre">le {{ $m->unite->nom }}</span></p>
                    <form method="post" action="{{ route('agent.marchandises.destroy', [$marchand, $m]) }}" data-confirmer="Retirer « {{ $m->designation }} » ?">
                        @csrf
                        @method('DELETE')
                        <button class="grid h-10 w-10 place-items-center rounded-full text-piment hover:bg-piment-pale" aria-label="Retirer {{ $m->designation }}"><x-icone nom="poubelle" :taille="18" /></button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif

    <a href="{{ route('vitrine', $marchand) }}" class="btn btn-contour mt-5 w-full">Voir la vitrine</a>
</x-layouts.terrain>
