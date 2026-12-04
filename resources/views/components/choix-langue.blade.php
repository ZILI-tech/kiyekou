{{--
    Choix de la langue (lot 3). Visible dès qu'une langue locale est activée par la direction,
    ou quand la page est affichée dans une autre langue que le français (aperçu de la direction).
    Chaque langue est écrite dans sa propre langue, telle que la direction l'a nommée.
--}}
@props(['sombre' => false])
@php
    $langues = \App\Models\Langue::actives();
    $courante = app()->getLocale();
    if ($courante !== \App\Models\Langue::SOURCE && ! $langues->contains('code', $courante)) {
        $langues = $langues->push(\App\Models\Langue::where('code', $courante)->first())->filter();
    }
    $nomCourant = $courante === \App\Models\Langue::SOURCE ? 'Français' : ($langues->firstWhere('code', $courante)?->nom ?? $courante);
@endphp
@if ($langues->isNotEmpty())
    <details {{ $attributes->merge(['class' => 'relative']) }} data-choix-langue>
        <summary @class([
            'flex h-11 cursor-pointer list-none items-center gap-1.5 rounded-full px-2.5 text-sm font-semibold [&::-webkit-details-marker]:hidden',
            'text-teinture hover:bg-voile' => ! $sombre,
            'text-white hover:bg-white/10' => $sombre,
        ]) aria-label="{{ __('Langue') }} : {{ $nomCourant }}">
            <x-icone nom="langue" :taille="20" />
            <span class="hidden max-w-[6rem] truncate sm:inline">{{ $nomCourant }}</span>
        </summary>
        <form method="post" action="{{ route('langue') }}" class="absolute right-0 z-50 mt-1 w-56 overflow-hidden rounded-xl border border-trait bg-white py-1 text-encre shadow-lg">
            @csrf
            <button type="submit" name="langue" value="fr" lang="fr" @class(['flex w-full items-center justify-between px-4 py-3 text-left hover:bg-voile', 'font-semibold text-teinture' => $courante === 'fr'])>
                Français @if ($courante === 'fr')<x-icone nom="valider" :taille="18" />@endif
            </button>
            @foreach ($langues as $langue)
                <button type="submit" name="langue" value="{{ $langue->code }}" lang="{{ $langue->code }}" @class(['flex w-full items-center justify-between px-4 py-3 text-left hover:bg-voile', 'font-semibold text-teinture' => $courante === $langue->code])>
                    {{ $langue->nom }} @if ($courante === $langue->code)<x-icone nom="valider" :taille="18" />@endif
                </button>
            @endforeach
        </form>
    </details>
@endif
