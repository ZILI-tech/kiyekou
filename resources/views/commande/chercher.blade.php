<x-layouts.public titre="Suivre ma commande" :recherche="false">
    <h1 class="text-3xl font-bold">Suivre ma commande</h1>
    <p class="mt-1 text-cendre">Saisissez le code reçu au moment de la commande, par exemple KYK-4F7Q2A.</p>

    <form method="post" action="{{ route('suivi.chercher') }}" class="mt-5 grid gap-4">
        @csrf
        <x-champ nom="code" libelle="Code de commande" requis autocapitalize="characters" autocomplete="off" placeholder="KYK-4F7Q2A" class="max-w-sm" />
        <div><button class="btn btn-primaire">Voir ma commande</button></div>
    </form>

    @auth
        <p class="mt-6"><a class="lien" href="{{ route('client.compte') }}">Voir toutes mes commandes</a></p>
    @endauth
</x-layouts.public>
