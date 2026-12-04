@props(['annonce', 'lue' => false])
{{-- Annonce de la direction dans l'espace du marchand (DIR-13). --}}
@php
    $fond = match ($annonce->type) {
        'fermeture', 'urgent' => 'border-piment/40 bg-piment-pale',
        'reunion' => 'border-teinture/30 bg-voile',
        default => 'border-mais bg-mais-pale',
    };
@endphp
<article {{ $attributes->class(['rounded-2xl border-2 p-4', $fond, 'opacity-80' => $lue]) }} aria-labelledby="annonce-{{ $annonce->id }}">
    <p class="flex flex-wrap items-center gap-x-2 text-sm font-semibold">
        <x-icone nom="annonce" :taille="18" />
        <span>{{ $annonce->libelleType() }}</span>
        <span class="font-normal text-cendre">{{ __('Direction du marché, :date', ['date' => $annonce->debut_le->translatedFormat('j F')]) }}</span>
    </p>
    <h2 id="annonce-{{ $annonce->id }}" class="mt-1 text-lg font-bold leading-snug">{{ $annonce->titre }}</h2>
    <p class="mt-1 whitespace-pre-line">{{ $annonce->texte }}</p>
    @if ($annonce->fin_le)
        <p class="mt-1 text-sm text-cendre">{{ __('Jusqu\'au :date.', ['date' => $annonce->fin_le->translatedFormat('l j F')]) }}</p>
    @endif
    @unless ($lue)
        <form method="post" action="{{ route('marchand.annonces.lue', $annonce) }}" class="mt-3">
            @csrf
            <button class="btn btn-contour btn-sm bg-white">{{ __('J\'ai lu') }}</button>
        </form>
    @endunless
</article>
