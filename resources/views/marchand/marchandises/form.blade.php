@php($existe = $marchandise->exists)
<x-layouts.marchand :titre="$existe ? __('Modifier une marchandise') : __('Nouvelle marchandise')" actif="marchandises" :retour="route('marchand.marchandises.index')">
    <h1 class="text-2xl font-bold">{{ $existe ? $marchandise->designation : __('Ajouter une marchandise') }}</h1>

    <form method="post" action="{{ $existe ? route('marchand.marchandises.update', $marchandise) : route('marchand.marchandises.store') }}" enctype="multipart/form-data" class="mt-5 grid gap-4">
        @csrf
        @if ($existe) @method('PUT') @endif

        <x-champ nom="designation" :libelle="__('Désignation')" :valeur="$marchandise->designation" requis maxlength="120" :placeholder="__('Riz local, tomate fraîche, pagne wax…')" />

        <div>
            <label for="categorie_id" class="etiquette">{{ __('Catégorie') }}</label>
            <select id="categorie_id" name="categorie_id" class="champ" required>
                <option value="">{{ __('Choisir') }}</option>
                @foreach ($categories as $categorie)
                    <optgroup label="{{ $categorie->libelle() }}">
                        <option value="{{ $categorie->id }}" @selected((int) old('categorie_id', $marchandise->categorie_id ?? ($categoriesDuMarchand[0] ?? null)) === $categorie->id)>{{ $categorie->nom }}</option>
                        @foreach ($categorie->enfants as $enfant)
                            <option value="{{ $enfant->id }}" @selected((int) old('categorie_id', $marchandise->categorie_id) === $enfant->id)>{{ $categorie->nom }} : {{ $enfant->nom }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            @error('categorie_id')<p class="erreur">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-cols-2 gap-3">
            <x-champ nom="prix" :libelle="__('Prix (F CFA)')" type="number" :valeur="$marchandise->prix" requis min="1" step="1" inputmode="numeric" />
            <div>
                <label for="unite_id" class="etiquette">{{ __('Unité') }}</label>
                <select id="unite_id" name="unite_id" class="champ" required>
                    <option value="">{{ __('Choisir') }}</option>
                    @foreach ($unites as $unite)
                        <option value="{{ $unite->id }}" @selected((int) old('unite_id', $marchandise->unite_id) === $unite->id)>{{ $unite->nom }}</option>
                    @endforeach
                </select>
                @error('unite_id')<p class="erreur">{{ $message }}</p>@enderror
            </div>
        </div>

        <fieldset>
            <legend class="etiquette">{{ __('Poids ou volume d\'une unité') }} <span class="font-normal text-cendre">{{ __('(facultatif)') }}</span></legend>
            <div class="grid grid-cols-[1fr_8rem] gap-3">
                <label for="contenance" class="sr-only">{{ __('Poids ou volume') }}</label>
                <input id="contenance" name="contenance" type="number" min="0.001" step="any" inputmode="decimal" class="champ"
                    value="{{ old('contenance', saisie($marchandise->contenance)) }}" placeholder="2,5">
                <label for="contenance_unite" class="sr-only">{{ __('Unité de mesure') }}</label>
                <select id="contenance_unite" name="contenance_unite" class="champ">
                    <option value="kg" @selected(old('contenance_unite', $marchandise->contenance_unite ?? 'kg') === 'kg')>{{ __('kilos') }}</option>
                    <option value="l" @selected(old('contenance_unite', $marchandise->contenance_unite) === 'l')>{{ __('litres') }}</option>
                </select>
            </div>
            <p class="aide mt-1">{{ __('Pour comparer les prix au kilo : un bol de riz pèse environ 2,5 kg. Inutile si vous vendez déjà au kilo ou au litre.') }}</p>
            @error('contenance')<p class="erreur">{{ $message }}</p>@enderror
            @error('contenance_unite')<p class="erreur">{{ $message }}</p>@enderror
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-champ nom="quantite" :libelle="$marchand->installation->avecStock() ? __('Quantité en stock') : __('Quantité en stock (facultatif pour un étal)')" type="number"
                :valeur="saisie($marchandise->quantite)" :requis="$marchand->installation->avecStock()" min="0" step="any" inputmode="decimal"
                :aide="__('La marchandise passe « Épuisée » quand le stock tombe à zéro.')" />
            <x-champ nom="seuil_alerte" :libelle="__('Me prévenir quand il en reste')" type="number" :valeur="saisie($marchandise->seuil_alerte)"
                min="0" step="any" inputmode="decimal" :aide="__('Facultatif. Exemple : 5 pour être prévenu à 5 unités.')" />
        </div>

        <x-champ nom="description" :libelle="__('Description')" type="textarea" :valeur="$marchandise->description" maxlength="500" rows="2" :placeholder="__('Origine, qualité, taille…')" />

        <div>
            <label for="photo" class="etiquette">{{ __('Photo') }} <span class="font-normal text-cendre">{{ __('(facultatif)') }}</span></label>
            <div class="flex items-center gap-3">
                <img id="apercu-marchandise" src="{{ photo_url($marchandise->photo) }}" alt="" @unless ($marchandise->photo) hidden @endunless class="h-16 w-16 rounded-xl object-cover">
                <input id="photo" name="photo" type="file" accept="image/*" capture="environment" data-compresser data-apercu="#apercu-marchandise" class="champ">
            </div>
            @error('photo')<p class="erreur">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-2 sm:grid-cols-2">
            <label class="case"><input type="checkbox" name="disponible" value="1" @checked(old('disponible', $marchandise->disponible ?? true))> {{ __('Disponible aujourd\'hui') }}</label>
            <label class="case"><input type="checkbox" name="visible" value="1" @checked(old('visible', $marchandise->visible ?? true))> {{ __('Visible sur ma vitrine') }}</label>
        </div>

        <div class="grid gap-2 sm:grid-cols-2">
            <button class="btn btn-primaire">{{ $existe ? __('Enregistrer') : __('Ajouter à ma vitrine') }}</button>
            @unless ($existe)
                <button name="suite" value="autre" class="btn btn-contour">{{ __('Ajouter et en saisir une autre') }}</button>
            @endunless
        </div>
    </form>

    @if ($existe)
        <form method="post" action="{{ route('marchand.marchandises.destroy', $marchandise) }}" class="mt-6" data-confirmer="{{ __('Retirer « :designation » de votre vitrine ?', ['designation' => $marchandise->designation]) }}">
            @csrf
            @method('DELETE')
            <button class="btn btn-piment w-full"><x-icone nom="poubelle" :taille="18" /> {{ __('Retirer de ma vitrine') }}</button>
        </form>
    @endif
</x-layouts.marchand>
