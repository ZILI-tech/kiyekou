@props(['marchand'])
{{-- Présence du jour d'après les jours déclarés par le marchand (ACC-08). Rien si aucun jour n'est déclaré. --}}
@if (! empty($marchand->jours_presence))
    @if ($marchand->estPresentAujourdhui())
        <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 font-medium text-feuille']) }}>
            <span class="h-2 w-2 rounded-full bg-feuille" aria-hidden="true"></span>Présent aujourd'hui
        </span>
    @else
        <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 text-cendre']) }}>
            <span class="h-2 w-2 rounded-full border border-cendre" aria-hidden="true"></span>Absent aujourd'hui
        </span>
    @endif
@endif
