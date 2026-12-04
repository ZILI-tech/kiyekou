{{--
    Bandeau de connexion (lot 3) : il apparaît quand le téléphone perd le réseau, quand la page affichée
    est une copie enregistrée (service worker public/sw.js), ou quand un envoi est bloqué faute de réseau.
--}}
@php
    $date = '<span x-text="quand"></span>';
@endphp
@unless (request()->routeIs('hors-connexion'))
    <div x-data="reseau" x-show="visible" x-cloak role="status" class="sticky top-0 z-40 border-b border-mais/50 bg-mais-pale text-encre">
        <div class="mx-auto flex max-w-3xl items-start gap-2 px-4 py-2.5 text-[0.95rem]">
            <x-icone nom="hors-ligne" :taille="20" class="mt-0.5" />
            <p class="min-w-0 flex-1">
                <span x-show="refus" class="font-semibold">{{ __('Pas de connexion internet : rien n\'a été envoyé. Réessayez quand le réseau revient.') }}</span>
                <span x-show="!refus && copie && horsLigne">{!! str_replace(':date', $date, e(__('Pas de connexion internet. Vous voyez la page enregistrée le :date.'))) !!}</span>
                <span x-show="!refus && copie && !horsLigne">{!! str_replace(':date', $date, e(__('Connexion lente : vous voyez la page enregistrée le :date.'))) !!}</span>
                <span x-show="!refus && !copie && horsLigne">{{ __('Pas de connexion internet. Les pages déjà ouvertes sur ce téléphone restent consultables.') }}</span>
            </p>
            <a x-show="horsLigne" href="{{ route('hors-connexion') }}" class="lien flex-none font-semibold">{{ __('Pages enregistrées') }}</a>
            <button x-show="copie && !horsLigne" type="button" class="lien flex-none font-semibold" @click="window.location.reload()">{{ __('Actualiser') }}</button>
        </div>
    </div>
@endunless
