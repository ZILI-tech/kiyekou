@props(['titre' => null, 'actif' => null, 'retour' => null])
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#2a3a86">
    <title>{{ $titre ? $titre.' – ' : '' }}Recensement – KIYèKOU</title>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icone-192.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $tete ?? '' }}
</head>
<body class="min-h-dvh bg-fond">
    <x-reseau />
    <header class="bg-teinture text-white">
        <div class="mx-auto flex max-w-3xl items-center gap-2 px-4 py-3">
            @if ($retour)
                <a href="{{ $retour }}" class="-ml-2 grid h-11 w-11 flex-none place-items-center rounded-full hover:bg-white/10" aria-label="Retour"><x-icone nom="fleche-gauche" /></a>
            @endif
            <div class="min-w-0">
                <p class="font-titre text-lg font-bold leading-tight">Recensement</p>
                <p class="truncate text-sm text-white/75">{{ auth()->user()->nom_complet }}, agent recenseur</p>
            </div>
            <form method="post" action="{{ route('deconnexion') }}" class="ml-auto">
                @csrf
                <button class="grid h-11 w-11 place-items-center rounded-full hover:bg-white/10" aria-label="Se déconnecter"><x-icone nom="sortie" /></button>
            </form>
        </div>
        <nav class="mx-auto flex max-w-3xl gap-1 px-3 pb-2" aria-label="Recensement">
            <a href="{{ route('agent.index') }}" @class(['rounded-lg px-3 py-2 text-sm font-semibold', 'bg-white text-teinture' => $actif === 'index', 'text-white/85' => $actif !== 'index'])>Mes inscriptions</a>
            <a href="{{ route('agent.marchands.create') }}" @class(['rounded-lg px-3 py-2 text-sm font-semibold', 'bg-white text-teinture' => $actif === 'nouveau', 'text-white/85' => $actif !== 'nouveau'])>Nouveau marchand</a>
        </nav>
    </header>
    <main id="contenu" class="mx-auto max-w-3xl px-4 py-5">
        <x-alertes />
        {{ $slot }}
    </main>
    {{ $scripts ?? '' }}
</body>
</html>
