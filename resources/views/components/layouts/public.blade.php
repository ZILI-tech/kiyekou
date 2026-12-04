@props([
    'titre' => null,
    'actif' => null,
    'retour' => null,
    'recherche' => true,
    'description' => null,
])
@php
    $marche = \App\Models\Marche::courant();
    $user = auth()->user();
    $monEspace = $user ? $user->routeAccueil() : route('connexion');
    $liens = [
        ['accueil', route('accueil'), __('Accueil'), 'accueil'],
        ['categories', route('categories.index'), __('Catégories'), 'categories'],
        ['budget', route('assistant'), __('Budget'), 'budget'],
        ['plan', route('plan'), __('Plan'), 'plan'],
        ['compte', $monEspace, $user ? __('Mon espace') : __('Connexion'), 'compte'],
    ];
    $articlesPanier = \App\Support\PanierSession::nombre();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#2a3a86">
    <title>{{ $titre ? $titre.' – ' : '' }}{{ $marche->nom }} – KIYèKOU</title>
    <meta name="description" content="{{ $description ?? __('Ce qu\'on vend au :marche, à quel prix et où : commandez à l\'avance et retirez avec un QR code.', ['marche' => $marche->nom]) }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icone-192.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('icone-192.png') }}">
    @include('partials.textes-js')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $tete ?? '' }}
</head>
<body class="min-h-dvh bg-white pb-24 md:pb-0">
    <x-reseau />
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:rounded-lg focus:bg-white focus:p-3">{{ __('Aller au contenu') }}</a>

    <header class="border-b border-trait bg-white">
        <div class="mx-auto flex max-w-3xl items-center gap-2 px-4 pt-3 {{ $recherche ? 'pb-2' : 'pb-3' }}">
            @if ($retour)
                <a href="{{ $retour }}" class="-ml-2 grid h-11 w-11 flex-none place-items-center rounded-full text-encre hover:bg-voile" aria-label="{{ __('Retour') }}">
                    <x-icone nom="fleche-gauche" />
                </a>
            @endif
            <a href="{{ route('accueil') }}" class="min-w-0">
                <span class="block font-titre text-[1.35rem] font-extrabold leading-none tracking-tight text-teinture">KIYèKOU</span>
                <span class="block truncate text-sm text-cendre">{{ $marche->nom }}</span>
            </a>
            <nav class="ml-auto hidden items-center gap-1 md:flex" aria-label="{{ __('Navigation principale') }}">
                @foreach ($liens as [$cle, $url, $libelle])
                    <a href="{{ $url }}" @class(['rounded-lg px-3 py-2 font-medium hover:bg-voile', 'text-teinture' => $actif === $cle]) @if ($actif === $cle) aria-current="page" @endif>{{ $libelle }}</a>
                @endforeach
            </nav>
            <a href="{{ route('suivi') }}" class="ml-auto flex-none rounded-lg px-2 py-2 text-sm font-semibold text-teinture md:ml-0">{{ __('Suivre ma commande') }}</a>
            <x-choix-langue class="flex-none" />
            @if ($articlesPanier > 0)
                <a href="{{ route('panier') }}" class="relative grid h-11 w-11 flex-none place-items-center rounded-full text-teinture hover:bg-voile" aria-label="{{ __('Mon panier') }} : {{ trans_choice(':n article|:n articles', $articlesPanier, ['n' => $articlesPanier]) }}">
                    <x-icone nom="panier" />
                    <span class="absolute right-0.5 top-0.5 min-w-5 rounded-full bg-mais px-1 text-center text-xs font-bold leading-5 text-encre" aria-hidden="true">{{ $articlesPanier }}</span>
                </a>
            @endif
        </div>
        @if ($recherche)
            <form action="{{ route('recherche') }}" method="get" role="search" class="mx-auto max-w-3xl px-4 pb-3">
                <label for="recherche-entete" class="sr-only">{{ __('Que cherchez-vous au marché ?') }}</label>
                <div class="flex gap-2">
                    <x-saisie-recherche id="recherche-entete" :valeur="request()->routeIs('recherche') ? request('q') : ''" />
                    <button class="btn btn-mais px-4" type="submit" aria-label="{{ __('Chercher') }}"><x-icone nom="chercher" /></button>
                </div>
            </form>
        @endif
    </header>

    <main id="contenu" class="mx-auto max-w-3xl px-4 py-5">
        <x-alertes />
        {{ $slot }}
    </main>

    <footer class="mx-auto max-w-3xl border-t border-trait px-4 pb-10 pt-6 text-sm text-cendre">
        <p class="font-semibold text-encre">{{ $marche->nom }}</p>
        @if ($marche->ville)<p>{{ $marche->ville }}</p>@endif
        @if ($marche->telephone_contact)
            <p>{{ traduire_html('Direction du marché : :telephone', ['telephone' => html('<a class="lien" href="tel:+'.tel_international($marche->telephone_contact).'">'.e(tel($marche->telephone_contact)).'</a>')]) }}</p>
        @endif
        <p class="mt-3 flex flex-wrap gap-x-4 gap-y-2">
            <a class="lien" href="{{ route('assistant') }}">{{ __('Composer un panier avec mon budget') }}</a>
            <a class="lien" href="{{ route('inscription.marchand') }}">{{ __('Je vends au marché : m\'inscrire') }}</a>
            <a class="lien" href="{{ route('suivi') }}">{{ __('Suivre une commande') }}</a>
        </p>
    </footer>

    <nav class="barre-nav fixed inset-x-0 bottom-0 z-30 border-t border-trait bg-white pb-[env(safe-area-inset-bottom)] md:hidden" aria-label="{{ __('Navigation principale') }}">
        <div class="mx-auto grid max-w-3xl grid-cols-5">
            @foreach ($liens as [$cle, $url, $libelle, $icone])
                <a href="{{ $url }}" class="flex flex-col items-center gap-0.5 pb-2 pt-1.5 text-[0.78rem] font-medium text-cendre" @if ($actif === $cle) aria-current="page" @endif>
                    <span class="trait-actif mb-1 h-[3px] w-8 rounded-full"></span>
                    <x-icone :nom="$icone" />
                    {{ $libelle }}
                </a>
            @endforeach
        </div>
    </nav>
    {{ $scripts ?? '' }}
</body>
</html>
