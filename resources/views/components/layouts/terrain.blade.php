@props(['titre' => null, 'actif' => null, 'retour' => null])
{{-- Écrans de recensement partagés : agent recenseur (mobile) ou direction (bureau). --}}
@if (auth()->user()->estDirection())
    <x-layouts.direction :titre="$titre" :actif="$actif === 'nouveau' ? 'recensement' : 'marchands'">
        @isset($tete)
            <x-slot:tete>{{ $tete }}</x-slot:tete>
        @endisset
        {{ $slot }}
    </x-layouts.direction>
@else
    <x-layouts.agent :titre="$titre" :actif="$actif" :retour="$retour">
        @isset($tete)
            <x-slot:tete>{{ $tete }}</x-slot:tete>
        @endisset
        {{ $slot }}
    </x-layouts.agent>
@endif
