@props([
    'nom',
    'libelle',
    'type' => 'text',
    'valeur' => null,
    'aide' => null,
    'requis' => false,
    'id' => null,
])
@php
    $id = $id ?? 'champ-'.str_replace(['[', ']', '.'], '-', $nom);
    $cle = str_replace(['[', ']'], ['.', ''], $nom);
    $erreur = $errors->first($cle);
@endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="etiquette">
        {{ $libelle }}
        @unless ($requis)<span class="font-normal text-cendre">{{ __('(facultatif)') }}</span>@endunless
    </label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $nom }}" class="champ" @if ($requis) required @endif
            @if ($erreur) aria-invalid="true" aria-describedby="{{ $id }}-erreur" @endif
            {{ $attributes->except('class') }}>{{ old($cle, $valeur) }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $nom }}" type="{{ $type }}" class="champ" value="{{ old($cle, $valeur) }}"
            @if ($requis) required @endif
            @if ($erreur) aria-invalid="true" aria-describedby="{{ $id }}-erreur" @endif
            {{ $attributes->except('class') }}>
    @endif
    @if ($aide)<p class="aide mt-1">{{ $aide }}</p>@endif
    @if ($erreur)<p id="{{ $id }}-erreur" class="erreur">{{ $erreur }}</p>@endif
</div>
