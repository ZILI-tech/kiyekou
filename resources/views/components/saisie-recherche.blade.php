@props(['id', 'valeur' => '', 'placeholder' => null])
{{-- Champ de recherche avec suggestions pendant la frappe (REC-08). Sans JavaScript, c'est un champ ordinaire. --}}
<div class="relative min-w-0 flex-1" x-data="suggestions(@js(route('recherche.suggestions')))" @click.outside="fermer()" @keydown.escape="fermer()">
    <input id="{{ $id }}" name="q" type="search" value="{{ $valeur }}" placeholder="{{ $placeholder ?? __('Riz, tomate, pagne, ciment…') }}" autocomplete="off" enterkeyhint="search"
        {{ $attributes->merge(['class' => 'champ']) }}
        x-ref="champ" role="combobox" aria-autocomplete="list" :aria-expanded="ouvert ? 'true' : 'false'" aria-controls="{{ $id }}-suggestions"
        :aria-activedescendant="actif >= 0 ? '{{ $id }}-suggestion-' + actif : null"
        @focus="charger()" @input.debounce.200ms="charger()"
        @keydown.arrow-down.prevent="bas()" @keydown.arrow-up.prevent="haut()" @keydown.enter="valider($event)">
    <div x-show="ouvert" x-cloak class="absolute inset-x-0 top-full z-40 mt-1 overflow-hidden rounded-xl border border-trait bg-white text-encre shadow-lg">
        <p x-show="titre" x-text="titre" class="px-4 pt-3 text-sm font-semibold text-cendre"></p>
        <ul id="{{ $id }}-suggestions" role="listbox" aria-label="{{ __('Suggestions') }}">
            <template x-for="(s, i) in liste" :key="i + s.url">
                <li :id="'{{ $id }}-suggestion-' + i" role="option" :aria-selected="i === actif ? 'true' : 'false'">
                    <a :href="s.url" class="flex min-h-12 items-center gap-3 px-4 py-2" :class="i === actif && 'bg-voile'" @mouseenter="actif = i">
                        <span class="min-w-0 flex-1 truncate" x-text="s.texte"></span>
                        <span x-show="s.type === 'rayon'" class="flex-none text-sm text-cendre">{{ __('Rayon') }}</span>
                        <span x-show="s.type === 'frequente' && ! titre" class="flex-none text-sm text-cendre">{{ __('Souvent cherché') }}</span>
                    </a>
                </li>
            </template>
        </ul>
    </div>
</div>
