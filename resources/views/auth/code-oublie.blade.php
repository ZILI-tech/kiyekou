<x-layouts.public :titre="__('Code secret oublié')" :recherche="false">
    <div class="mx-auto max-w-md">
        <h1 class="text-3xl font-bold">{{ __('Code secret oublié') }}</h1>
        <p class="mt-2">{{ __('La direction du marché peut vous donner un nouveau code. Présentez-vous à son bureau ou appelez-la avec le numéro de votre compte.') }}</p>
        @if ($marche->telephone_contact)
            <a href="tel:+{{ tel_international($marche->telephone_contact) }}" class="btn btn-primaire mt-5 w-full"><x-icone nom="telephone" /> {{ __('Appeler la direction : :telephone', ['telephone' => tel($marche->telephone_contact)]) }}</a>
        @endif
        <p class="mt-6"><a class="lien" href="{{ route('connexion') }}">{{ __('Retour à la connexion') }}</a></p>
    </div>
</x-layouts.public>
