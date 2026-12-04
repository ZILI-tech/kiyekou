@props(['marchand', 'lien' => null])
@php($lien = $lien ?? route('vitrine', $marchand))
<a href="{{ $lien }}" class="surface flex items-center gap-3 p-3 hover:border-teinture">
    @if ($marchand->photo)
        <img src="{{ photo_url($marchand->photo) }}" alt="" loading="lazy" class="h-14 w-14 flex-none rounded-xl object-cover">
    @else
        <span class="grid h-14 w-14 flex-none place-items-center rounded-xl bg-voile font-titre text-lg font-bold text-teinture" aria-hidden="true">{{ $marchand->initiales() }}</span>
    @endif
    <span class="min-w-0 flex-1">
        <span class="block truncate font-semibold">{{ $marchand->nom_commercial }}</span>
        <span class="block truncate text-sm text-cendre">{{ $marchand->installation->libelle() }}@if ($marchand->emplacement()), {{ $marchand->emplacement() }}@endif</span>
        @if ($marchand->repere)
            <span class="block truncate text-sm text-cendre">{{ $marchand->repere }}</span>
        @endif
        <x-presence :marchand="$marchand" class="mt-0.5 text-sm" />
    </span>
    @isset($marchand->marchandises_count)
        <span class="flex-none text-right text-sm text-cendre">
            <span class="block font-titre text-lg font-bold text-encre">{{ $marchand->marchandises_count }}</span>
            {{ trans_choice('article|articles', $marchand->marchandises_count) }}
        </span>
    @endisset
</a>
