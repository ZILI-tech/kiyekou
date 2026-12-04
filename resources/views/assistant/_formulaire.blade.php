{{-- Budget, plat ou produit, préférence : le formulaire de l'assistant (BUD-01). --}}
@php
    $montants = [500, 1000, 2000, 5000];
    $etat = [
        'budget' => (string) ($budget ?? ''),
        'plat' => $plat?->slug ?? (string) request('plat', ''),
        'q' => $q,
        'proche' => request('preference') === 'proche',
        'personnes' => $personnes ?? null,
        'personnesParPlat' => $plats->pluck('personnes', 'slug'),
    ];
@endphp
<form method="get" action="{{ route('assistant') }}" class="grid gap-6" x-data="formulaireBudget(@js($etat))" @submit="envoyer($event)" novalidate>
    <div>
        <label for="budget" class="etiquette text-lg">{{ __('Mon budget') }}</label>
        <div class="flex items-center gap-2">
            <input id="budget" name="budget" type="text" inputmode="numeric" autocomplete="off" x-model="budget" @input="budget = budget.replace(/\D/g, '').slice(0, 7)"
                class="champ prix h-16 max-w-[12rem] text-[2rem]" placeholder="1000" aria-describedby="budget-aide @isset($erreurs['budget']) budget-erreur @endisset"
                @isset($erreurs['budget']) aria-invalid="true" @endisset>
            <span class="prix text-[2rem]" aria-hidden="true">F</span>
        </div>
        <p id="budget-aide" class="aide mt-1">{{ __('En francs CFA. Le panier proposé ne dépassera pas ce montant.') }}</p>
        @isset($erreurs['budget'])<p id="budget-erreur" class="erreur">{{ $erreurs['budget'] }}</p>@endisset
        <div class="mt-2 flex flex-wrap gap-2" role="group" aria-label="{{ __('Montants rapides') }}">
            @foreach ($montants as $montant)
                <button type="button" class="puce" @click="budget = '{{ $montant }}'" :class="budget === '{{ $montant }}' && 'bg-teinture text-white'">{{ fcfa($montant) }}</button>
            @endforeach
        </div>
    </div>

    <fieldset>
        <legend class="etiquette text-lg">{{ __('Pour préparer') }}</legend>
        @if ($plats->isEmpty())
            <p class="text-cendre">{{ __('La direction du marché n\'a pas encore saisi de plats. Tapez ce que vous voulez acheter ci-dessous.') }}</p>
        @else
            <div class="grid grid-cols-2 gap-2">
                @foreach ($plats as $p)
                    <label class="case min-h-16 items-start py-3">
                        <input type="radio" name="plat" value="{{ $p->slug }}" x-model="plat" @change="choisirPlat()" class="mt-1">
                        <span class="min-w-0">
                            <span class="block text-2xl leading-none" aria-hidden="true">{{ $p->pictogramme }}</span>
                            <span class="mt-1 block font-semibold leading-snug">{{ $p->nom }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        @endif
        @isset($erreurs['plat'])<p class="erreur">{{ $erreurs['plat'] }}</p>@endisset
    </fieldset>

    <div x-show="plat !== ''" x-cloak>
        <label for="personnes" class="etiquette">{{ __('Pour combien de personnes ?') }}</label>
        <div class="flex items-center gap-2">
            <button type="button" class="btn btn-contour h-12 w-12 p-0 text-xl" @click="changerPersonnes(-1)" aria-label="{{ __('Une personne de moins') }}">−</button>
            <input id="personnes" name="personnes" type="number" min="1" max="50" inputmode="numeric" class="champ h-12 w-20 text-center text-lg font-semibold"
                x-model.number="personnes" @input="personnesChoisies = true" :disabled="plat === ''">
            <button type="button" class="btn btn-contour h-12 w-12 p-0 text-xl" @click="changerPersonnes(1)" aria-label="{{ __('Une personne de plus') }}">+</button>
        </div>
        <p class="aide mt-1">{{ __('Les quantités proposées suivent le nombre de personnes.') }}</p>
    </div>

    <div>
        <label for="assistant-q" class="etiquette">{{ __('Ou ce que vous voulez acheter') }}</label>
        <input id="assistant-q" name="q" x-model="q" @input="if (q.trim() !== '') plat = ''" maxlength="60" class="champ" placeholder="{{ __('charbon, riz, savon, pâte…') }}" autocomplete="off">
        <p class="aide mt-1">{{ __('Un plat de la liste, ou un produit : vous verrez combien vous pouvez en acheter.') }}</p>
    </div>

    <label class="case">
        <input type="checkbox" name="preference" value="proche" x-model="proche">
        <span>{{ __('Préférer les vendeurs les plus proches de moi') }} <span class="block text-sm text-cendre">{{ __('Sinon : les moins chers d\'abord.') }}</span></span>
    </label>
    <input type="hidden" name="lat" x-ref="lat" value="{{ request('lat') }}">
    <input type="hidden" name="lng" x-ref="lng" value="{{ request('lng') }}">
    <p x-show="message" x-text="message" class="text-sm text-cendre" aria-live="polite"></p>

    <button class="btn btn-mais w-full text-lg sm:w-auto">{{ __('Composer mon panier') }}</button>
</form>
