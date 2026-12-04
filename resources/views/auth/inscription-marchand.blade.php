<x-layouts.public :titre="__('Inscription marchand')" actif="compte" :recherche="false">
    <x-slot:tete>@vite('resources/js/carte.js')</x-slot:tete>

    <h1 class="text-3xl font-bold">{{ __('Je vends au marché') }}</h1>
    <p class="mt-1 text-cendre">{{ __('Inscription au :marche en quatre étapes. La direction vérifie votre fiche, puis votre vitrine devient visible des clients.', ['marche' => $marche->nom]) }}</p>

    <div class="mt-5">
        @include('partials.fiche-marchand', [
            'mode' => 'inscription',
            'action' => route('inscription.marchand.envoyer'),
            'libelleEnvoi' => __('Envoyer mon inscription'),
        ])
    </div>

    <p class="mt-8 text-sm text-cendre">{{ __('Vous préférez être inscrit sur place ? Un agent de la direction du marché peut remplir la fiche avec vous.') }}</p>
</x-layouts.public>
