<x-layouts.marchand :titre="__('Ma fiche')" actif="fiche">
    <x-slot:tete>@vite('resources/js/carte.js')</x-slot:tete>

    <h1 class="text-2xl font-bold">{{ __('Ma fiche et mon emplacement') }}</h1>
    <p class="mb-5 mt-1 text-cendre">{{ __('Si vous changez d\'emplacement, la direction du marché le vérifiera.') }}</p>

    @include('partials.fiche-marchand', [
        'mode' => 'fiche',
        'action' => route('marchand.fiche.update'),
        'methode' => 'PUT',
        'libelleEnvoi' => __('Enregistrer ma fiche'),
    ])
</x-layouts.marchand>
