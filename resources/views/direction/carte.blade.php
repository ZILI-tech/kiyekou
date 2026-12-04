<x-layouts.direction titre="Carte des marchands" actif="carte">
    <x-slot:tete>@vite('resources/js/carte.js')</x-slot:tete>

    <form id="filtres-carte" class="surface grid gap-3 p-4 md:grid-cols-3" onsubmit="return false">
        <div>
            <label for="carte-categorie" class="etiquette">Catégorie</label>
            <select id="carte-categorie" name="categorie" class="champ">
                <option value="">Toutes</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->libelle() }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="carte-statut" class="etiquette">Statut de la fiche</label>
            <select id="carte-statut" name="statut" class="champ">
                <option value="">Tous</option>
                @foreach ($statuts as $s)<option value="{{ $s->value }}">{{ $s->libelle() }}</option>@endforeach
            </select>
        </div>
        <p class="self-end text-cendre"><span id="nombre-carte" class="font-semibold text-encre">…</span> marchands affichés</p>
    </form>

    <div data-carte="plan" data-source="{{ route('direction.carte.donnees') }}" data-filtres="#filtres-carte" data-compteur="#nombre-carte"
        data-lat="{{ $marche->latitude }}" data-lng="{{ $marche->longitude }}" data-zoom="{{ $marche->zoom }}"
        class="mt-4 h-[70vh] min-h-[420px] overflow-hidden rounded-2xl border border-trait bg-voile" role="application" aria-label="Carte des marchands"></div>

    <ul class="mt-3 flex flex-wrap gap-4 text-sm" aria-label="Légende">
        <li class="flex items-center gap-2"><span class="h-4 w-4 rounded-full border-[3px] border-teinture bg-white"></span> Actif</li>
        <li class="flex items-center gap-2"><span class="h-4 w-4 rounded-full border-[3px] border-[#b88700] bg-white"></span> En attente de validation</li>
        <li class="flex items-center gap-2"><span class="h-4 w-4 rounded-full border-[3px] border-piment bg-white"></span> Refusé ou suspendu</li>
    </ul>
</x-layouts.direction>
