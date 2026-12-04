<x-layouts.public :titre="__('Connexion')" actif="compte" :recherche="false">
    <div class="mx-auto max-w-md">
        <h1 class="text-3xl font-bold">{{ __('Connexion') }}</h1>
        <p class="mt-1 text-cendre">{{ __('Marchands, agents, direction et clients : connectez-vous avec votre numéro de téléphone.') }}</p>

        <form method="post" action="{{ route('connexion.envoyer') }}" class="mt-6 grid gap-4">
            @csrf
            <x-champ nom="telephone" :libelle="__('Téléphone')" type="tel" requis inputmode="tel" autocomplete="username" placeholder="90 12 34 56" autofocus />
            <x-champ nom="password" :libelle="__('Code secret')" type="password" requis autocomplete="current-password" />
            <label class="case">
                <input type="checkbox" name="souvenir" value="1" @checked(old('souvenir'))>
                {{ __('Rester connecté sur ce téléphone') }}
            </label>
            <button class="btn btn-primaire w-full">{{ __('Se connecter') }}</button>
        </form>

        <p class="mt-4"><a class="lien" href="{{ route('code.oublie') }}">{{ __('Code secret oublié ?') }}</a></p>

        <div class="mt-8 grid gap-3 border-t border-trait pt-6">
            <p class="font-semibold">{{ __('Pas encore de compte ?') }}</p>
            <a href="{{ route('inscription.marchand') }}" class="btn btn-mais">{{ __('Je vends au marché') }}</a>
            <a href="{{ route('inscription') }}" class="btn btn-contour">{{ __('Je suis client') }}</a>
            <p class="text-sm text-cendre">{{ __('Le compte client est facultatif : vous pouvez commander sans compte.') }}</p>
        </div>
    </div>
</x-layouts.public>
