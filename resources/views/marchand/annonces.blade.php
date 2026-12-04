<x-layouts.marchand :titre="__('Annonces de la direction')" actif="annonces">
    @if ($annonces->isEmpty())
        <div class="surface p-5">
            <p class="font-semibold">{{ __('Aucune annonce pour l\'instant.') }}</p>
            <p class="mt-1 text-cendre">{{ __('Les annonces de la direction du marché (fermeture, réunion) s\'afficheront ici.') }}</p>
        </div>
    @else
        <div class="grid gap-3">
            @foreach ($annonces as $annonce)
                <x-annonce :annonce="$annonce" :lue="$annonce->lectures->isNotEmpty() || ! $annonce->estEnCours()" />
            @endforeach
        </div>
    @endif
</x-layouts.marchand>
