<x-layouts.public titre="Connexion" actif="compte" :recherche="false">
    <div class="mx-auto max-w-md">
        <h1 class="text-3xl font-bold">Connexion</h1>
        <p class="mt-1 text-cendre">Marchands, agents, direction et clients : connectez-vous avec votre numéro de téléphone.</p>

        <form method="post" action="{{ route('connexion.envoyer') }}" class="mt-6 grid gap-4">
            @csrf
            <x-champ nom="telephone" libelle="Téléphone" type="tel" requis inputmode="tel" autocomplete="username" placeholder="90 12 34 56" autofocus />
            <x-champ nom="password" libelle="Code secret" type="password" requis autocomplete="current-password" />
            <label class="case">
                <input type="checkbox" name="souvenir" value="1" @checked(old('souvenir'))>
                Rester connecté sur ce téléphone
            </label>
            <button class="btn btn-primaire w-full">Se connecter</button>
        </form>

        <p class="mt-4"><a class="lien" href="{{ route('code.oublie') }}">Code secret oublié ?</a></p>

        <div class="mt-8 grid gap-3 border-t border-trait pt-6">
            <p class="font-semibold">Pas encore de compte ?</p>
            <a href="{{ route('inscription.marchand') }}" class="btn btn-mais">Je vends au marché</a>
            <a href="{{ route('inscription') }}" class="btn btn-contour">Je suis client</a>
            <p class="text-sm text-cendre">Le compte client est facultatif : vous pouvez commander sans compte.</p>
        </div>
    </div>
</x-layouts.public>
