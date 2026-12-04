{{-- Retrait au marché ou livraison à domicile, dans le formulaire de commande ou de panier (lot 3). --}}
@if ($quartiers->isNotEmpty())
    <fieldset class="grid gap-3" x-data="{ mode: @js(old('mode_retrait', 'marche')), quartier: @js((string) old('quartier_livraison_id', '')), frais: @js($quartiers->mapWithKeys(fn ($q) => [(string) $q->id => fcfa($q->frais)])) }">
        <legend class="mb-2 text-lg font-bold">{{ __('Retrait ou livraison') }}</legend>
        <div class="grid grid-cols-2 gap-2">
            <label class="case items-start py-3" :class="mode === 'marche' && 'border-teinture bg-voile'">
                <input type="radio" name="mode_retrait" value="marche" x-model="mode" class="mt-1">
                <span><span class="block font-semibold">{{ __('Je viens au marché') }}</span><span class="block text-sm text-cendre">{{ __('Retrait avec le QR code') }}</span></span>
            </label>
            <label class="case items-start py-3" :class="mode === 'livraison' && 'border-teinture bg-voile'">
                <input type="radio" name="mode_retrait" value="livraison" x-model="mode" class="mt-1">
                <span><span class="block font-semibold">{{ __('Livraison à domicile') }}</span><span class="block text-sm text-cendre">{{ __('Un livreur du marché vous l\'apporte') }}</span></span>
            </label>
        </div>
        @error('mode_retrait')<p class="erreur">{{ $message }}</p>@enderror
        <div x-show="mode === 'livraison'" x-cloak class="grid gap-3">
            <div>
                <label for="quartier_livraison_id" class="etiquette">{{ __('Quartier de livraison') }}</label>
                <select id="quartier_livraison_id" name="quartier_livraison_id" class="champ" x-model="quartier" :required="mode === 'livraison'" @error('quartier_livraison_id') aria-invalid="true" @enderror>
                    <option value="">{{ __('Choisir') }}</option>
                    @foreach ($quartiers as $q)
                        <option value="{{ $q->id }}">{{ $q->nom }}, {{ fcfa($q->frais) }}</option>
                    @endforeach
                </select>
                @error('quartier_livraison_id')<p class="erreur">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="adresse_livraison" class="etiquette">{{ __('Adresse ou repère') }}</label>
                <input id="adresse_livraison" name="adresse_livraison" class="champ" maxlength="200" value="{{ old('adresse_livraison') }}" :required="mode === 'livraison'"
                    placeholder="{{ __('Derrière la pharmacie, portail bleu') }}" @error('adresse_livraison') aria-invalid="true" @enderror>
                @error('adresse_livraison')<p class="erreur">{{ $message }}</p>@enderror
            </div>
            <p class="rounded-xl bg-mais-pale px-4 py-3 text-sm" x-show="quartier">
                {{ traduire_html('Frais de livraison : :frais, à payer au livreur avec ce qui n\'est pas payé en ligne. Vous recevrez un code à lui donner à la réception.', ['frais' => html('<strong x-text="frais[quartier]"></strong>')]) }}
            </p>
        </div>
    </fieldset>
@endif
