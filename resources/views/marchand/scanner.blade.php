<x-layouts.marchand :titre="__('Scanner')" actif="scanner">
    <x-slot:tete>@vite('resources/js/scanner.js')</x-slot:tete>

    <h1 class="text-2xl font-bold">{{ __('Scanner le QR code du client') }}</h1>
    <p data-scanner-etat class="mt-1 text-cendre" aria-live="polite">{{ __('Ouverture de la caméra…') }}</p>

    <div data-scanner hidden class="mt-4 overflow-hidden rounded-2xl bg-encre">
        <video class="aspect-square w-full object-cover" muted playsinline></video>
    </div>

    <form method="post" action="{{ route('marchand.scanner.chercher') }}" data-scanner-formulaire class="surface mt-5 grid gap-3 p-4">
        @csrf
        <x-champ nom="code" :libelle="__('Ou saisissez le code de la commande')" requis autocapitalize="characters" autocomplete="off" placeholder="KYK-4F7Q2A" />
        <button class="btn btn-primaire">{{ __('Ouvrir la commande') }}</button>
    </form>

    <p class="mt-4 text-sm text-cendre">{{ __('Astuce : l\'appareil photo du téléphone lit aussi le QR code. Il ouvre directement l\'écran de retrait si vous êtes connecté.') }}</p>
</x-layouts.marchand>
