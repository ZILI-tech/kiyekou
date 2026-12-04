@php($existe = $element->exists)
<x-layouts.direction :titre="($existe ? 'Modifier : ' : '').$config['titre']" actif="listes">
    <a href="{{ route('direction.listes.index', $liste) }}" class="lien text-sm">Retour à la liste</a>
    <h2 class="mt-2 text-xl font-bold">{{ $existe ? $element->nom : $config['nouveau'] }}</h2>

    <form method="post" action="{{ $existe ? route('direction.listes.update', [$liste, $element->id]) : route('direction.listes.store', $liste) }}" class="surface mt-4 grid max-w-xl gap-4 p-5">
        @csrf
        @if ($existe) @method('PUT') @endif

        <x-champ nom="nom" libelle="Nom" :valeur="$element->nom" requis maxlength="80" />

        @if ($liste === 'types')
            <div>
                <label for="famille" class="etiquette">Famille</label>
                <select id="famille" name="famille" class="champ" required>
                    @foreach (\App\Enums\FamilleType::cases() as $famille)
                        <option value="{{ $famille->value }}" @selected(old('famille', $element->famille?->value) === $famille->value)>{{ $famille->libelle() }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        @if ($liste === 'categories')
            <div>
                <label for="parent_id" class="etiquette">Catégorie parente <span class="font-normal text-cendre">(pour une sous-catégorie)</span></label>
                <select id="parent_id" name="parent_id" class="champ">
                    <option value="">Aucune : catégorie principale</option>
                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}" @selected((int) old('parent_id', $element->parent_id) === $parent->id)>{{ $parent->libelle() }}</option>
                    @endforeach
                </select>
            </div>
            <x-champ nom="pictogramme" libelle="Pictogramme" :valeur="$element->pictogramme" maxlength="16" aide="Un émoji qui aide à reconnaître la catégorie, par exemple 🌾 ou 🐟." class="max-w-xs" />
            <label class="case">
                <input type="checkbox" name="premiere_necessite" value="1" @checked(old('premiere_necessite', $element->premiere_necessite))>
                Produits de première nécessité
            </label>
        @endif

        @if ($liste === 'unites')
            <x-champ nom="abreviation" libelle="Abréviation" :valeur="$element->abreviation" requis maxlength="20" class="max-w-xs" />
            <fieldset class="max-w-md">
                <legend class="etiquette">Équivaut à <span class="font-normal text-cendre">(facultatif)</span></legend>
                <div class="grid grid-cols-[1fr_8rem] gap-3">
                    <label for="quantite_base" class="sr-only">Quantité</label>
                    <input id="quantite_base" name="quantite_base" type="number" min="0.001" step="any" inputmode="decimal" class="champ"
                        value="{{ old('quantite_base', saisie($element->quantite_base)) }}" placeholder="50">
                    <label for="base" class="sr-only">Mesure</label>
                    <select id="base" name="base" class="champ">
                        <option value="kg" @selected(old('base', $element->base ?? 'kg') === 'kg')>kilos</option>
                        <option value="l" @selected(old('base', $element->base) === 'l')>litres</option>
                    </select>
                </div>
                <p class="aide mt-1">Sert à comparer les prix au kilo ou au litre : 1 kilo pour « kilogramme », 50 kilos pour « sac de 50 kg ». Laissez vide pour un bol, un tas ou une pièce.</p>
                @error('quantite_base')<p class="erreur">{{ $message }}</p>@enderror
            </fieldset>
        @endif

        @if ($liste === 'quartiers')
            <x-champ nom="frais" libelle="Frais de livraison (F)" type="number" :valeur="$element->frais" requis min="0" max="100000" step="25" class="max-w-xs"
                aide="Payés par le client au livreur, à la livraison." />
        @endif

        @if (in_array($liste, ['categories', 'secteurs', 'zones', 'quartiers'], true))
            <x-champ nom="description" libelle="Description" :valeur="$element->description" maxlength="200" />
        @endif

        <x-champ nom="ordre" libelle="Ordre d'affichage" type="number" :valeur="$element->ordre" min="0" max="999" aide="Les plus petits nombres s'affichent en premier." class="max-w-xs" />

        <div><button class="btn btn-primaire">{{ $existe ? 'Enregistrer' : 'Ajouter' }}</button></div>
    </form>
</x-layouts.direction>
