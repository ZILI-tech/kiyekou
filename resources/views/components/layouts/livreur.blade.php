@props(['titre' => null, 'actif' => null, 'retour' => null])
@php
    $user = auth()->user();
    $nonLues = $user->unreadNotifications()->count();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#2a3a86">
    <title>{{ $titre ? $titre.' – ' : '' }}{{ __('Livraisons') }} – KIYèKOU</title>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icone-192.png') }}" type="image/png">
    @include('partials.textes-js')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $tete ?? '' }}
</head>
<body class="min-h-dvh bg-fond" data-notifications="{{ route('notifications.compte') }}" data-non-lues="{{ $nonLues }}">
    <x-reseau />
    <header class="bg-teinture text-white">
        <div class="mx-auto flex max-w-3xl items-center gap-2 px-4 py-3">
            @if ($retour)
                <a href="{{ $retour }}" class="-ml-2 grid h-11 w-11 flex-none place-items-center rounded-full hover:bg-white/10" aria-label="{{ __('Retour') }}"><x-icone nom="fleche-gauche" /></a>
            @endif
            <div class="min-w-0 flex-1">
                <p class="font-titre text-lg font-bold leading-tight">{{ __('Livraisons') }}</p>
                <p class="truncate text-sm text-white/75">{{ $user->nom_complet }}, {{ mb_strtolower(__('Livreur')) }}</p>
            </div>
            <x-choix-langue sombre class="flex-none" />
            <a href="{{ route('notifications') }}" class="relative grid h-11 w-11 flex-none place-items-center rounded-full hover:bg-white/10" aria-label="{{ __('Notifications') }}">
                <x-icone nom="cloche" />
                @if ($nonLues > 0)<span class="absolute right-1 top-1 min-w-5 rounded-full bg-mais px-1 text-center text-xs font-bold leading-5 text-encre">{{ $nonLues }}</span>@endif
            </a>
            <form method="post" action="{{ route('deconnexion') }}">
                @csrf
                <button class="grid h-11 w-11 place-items-center rounded-full hover:bg-white/10" aria-label="{{ __('Se déconnecter') }}"><x-icone nom="sortie" /></button>
            </form>
        </div>
    </header>
    <main id="contenu" class="mx-auto max-w-3xl px-4 py-5">
        <x-alertes />
        {{ $slot }}
    </main>
    {{ $scripts ?? '' }}
</body>
</html>
