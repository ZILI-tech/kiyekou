@props(['titre' => null, 'actif' => null, 'retour' => null])
@php
    $user = auth()->user();
    $marchand = $user->marchand;
    $nonLues = $user->unreadNotifications()->count();
    $aTraiter = \App\Models\Commande::where('marchand_id', $marchand->id)
        ->whereIn('statut', ['nouvelle', 'en_preparation'])->count();
    $annoncesNonLues = \App\Models\Annonce::pour($marchand)->enCours()->nonLuesPar($user)->count();
    $dansPlus = ['ventes', 'statistiques', 'fiche', 'annonces', 'argent'];
    $onglets = [
        ['tableau', route('marchand.tableau'), __('Accueil'), 'accueil'],
        ['commandes', route('marchand.commandes.index'), __('Commandes'), 'commandes'],
        ['scanner', route('marchand.scanner'), __('Scanner'), 'scanner'],
        ['marchandises', route('marchand.marchandises.index'), __('Marchandises'), 'marchandises'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#2a3a86">
    <title>{{ $titre ? $titre.' – ' : '' }}{{ $marchand->nom_commercial }} – KIYèKOU</title>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icone-192.png') }}" type="image/png">
    @include('partials.textes-js')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $tete ?? '' }}
</head>
<body class="min-h-dvh bg-fond pb-24" data-notifications="{{ route('notifications.compte') }}" data-non-lues="{{ $nonLues }}">
    <x-reseau />
    <header class="bg-teinture text-white">
        <div class="mx-auto flex max-w-3xl items-center gap-2 px-4 py-3">
            @if ($retour)
                <a href="{{ $retour }}" class="-ml-2 grid h-11 w-11 flex-none place-items-center rounded-full hover:bg-white/10" aria-label="{{ __('Retour') }}">
                    <x-icone nom="fleche-gauche" />
                </a>
            @endif
            <div class="min-w-0 flex-1">
                <p class="truncate font-titre text-lg font-bold leading-tight">{{ $marchand->nom_commercial }}</p>
                <p class="truncate text-sm text-white/75">{{ $titre ?? __('Espace marchand') }}</p>
            </div>
            <x-choix-langue sombre class="flex-none" />
            <a href="{{ route('notifications') }}" class="relative grid h-11 w-11 flex-none place-items-center rounded-full hover:bg-white/10" aria-label="{{ __('Notifications') }}">
                <x-icone nom="cloche" />
                <span data-compteur-notifications @if ($nonLues === 0) hidden @endif class="absolute right-1 top-1 min-w-5 rounded-full bg-mais px-1 text-center text-xs font-bold leading-5 text-encre">{{ $nonLues }}</span>
            </a>
        </div>
    </header>

    <div data-alerte-direct hidden class="sticky top-0 z-20 bg-mais text-encre">
        <div class="mx-auto flex max-w-3xl items-center gap-3 px-4 py-3">
            <x-icone nom="cloche" />
            <p data-texte class="flex-1 font-semibold"></p>
            <a href="{{ route('marchand.commandes.index') }}" class="btn btn-primaire btn-sm">{{ __('Voir') }}</a>
        </div>
    </div>

    @if ($marchand->statut !== \App\Enums\StatutMarchand::Actif)
        <div class="border-b border-mais bg-mais-pale">
            <div class="mx-auto max-w-3xl px-4 py-3 text-[0.95rem]">
                <p class="font-semibold">{{ $marchand->statut->libelle() }}</p>
                <p>
                    @switch($marchand->statut)
                        @case(\App\Enums\StatutMarchand::EnAttente)
                            {{ __('Votre vitrine sera visible des clients dès que la direction du marché aura validé votre fiche. Ajoutez déjà vos marchandises.') }}
                            @break
                        @case(\App\Enums\StatutMarchand::Refuse)
                            {{ __('Motif : :motif.', ['motif' => $marchand->motif_statut]) }} {{ traduire_html(':lien pour la renvoyer.', ['lien' => html('<a class="lien" href="'.route('marchand.fiche').'">'.e(__('Corrigez votre fiche')).'</a>')]) }}
                            @break
                        @default
                            {{ __('Motif : :motif.', ['motif' => $marchand->motif_statut]) }} {{ __('Vous ne recevez plus de commandes. Contactez la direction du marché.') }}
                    @endswitch
                </p>
            </div>
        </div>
    @elseif ($marchand->emplacement_a_valider)
        <div class="border-b border-trait bg-voile">
            <p class="mx-auto max-w-3xl px-4 py-2 text-sm">{{ __('Votre nouvel emplacement attend la vérification de la direction.') }}</p>
        </div>
    @endif

    <main id="contenu" class="mx-auto max-w-3xl px-4 py-5">
        <x-alertes />
        {{ $slot }}
    </main>

    <nav class="barre-nav fixed inset-x-0 bottom-0 z-30 border-t border-trait bg-white pb-[env(safe-area-inset-bottom)]" aria-label="{{ __('Espace marchand') }}" x-data="{ plus: false }">
        <div class="mx-auto grid max-w-3xl grid-cols-5">
            @foreach ($onglets as [$cle, $url, $libelle, $icone])
                @if ($cle === 'scanner')
                    <a href="{{ $url }}" class="flex flex-col items-center gap-0.5 pb-2 pt-1 text-[0.78rem] font-semibold text-encre" @if ($actif === $cle) aria-current="page" @endif>
                        <span class="-mt-5 grid h-14 w-14 place-items-center rounded-full border-4 border-white bg-mais text-encre shadow-sm"><x-icone nom="scanner" :taille="26" /></span>
                        {{ $libelle }}
                    </a>
                @else
                    <a href="{{ $url }}" class="relative flex flex-col items-center gap-0.5 pb-2 pt-1.5 text-[0.78rem] font-medium text-cendre" @if ($actif === $cle) aria-current="page" @endif>
                        <span class="trait-actif mb-1 h-[3px] w-8 rounded-full"></span>
                        <x-icone :nom="$icone" />
                        {{ $libelle }}
                        @if ($cle === 'commandes' && $aTraiter > 0)
                            <span class="absolute left-1/2 top-1 ml-2 min-w-5 rounded-full bg-piment px-1 text-center text-xs font-bold leading-5 text-white">{{ $aTraiter }}</span>
                        @endif
                    </a>
                @endif
            @endforeach
            <button type="button" @click="plus = true" class="relative flex flex-col items-center gap-0.5 pb-2 pt-1.5 text-[0.78rem] font-medium {{ in_array($actif, $dansPlus, true) ? 'text-teinture' : 'text-cendre' }}">
                <span class="mb-1 h-[3px] w-8 rounded-full {{ in_array($actif, $dansPlus, true) ? 'bg-mais' : '' }}"></span>
                <x-icone nom="points" />
                {{ __('Plus') }}
                @if ($annoncesNonLues > 0)
                    <span class="absolute left-1/2 top-1 ml-2 min-w-5 rounded-full bg-piment px-1 text-center text-xs font-bold leading-5 text-white">{{ $annoncesNonLues }}</span>
                @endif
            </button>
        </div>

        <div x-show="plus" x-cloak class="fixed inset-0 z-40 bg-encre/40" @click="plus = false" @keydown.escape.window="plus = false"></div>
        <div x-show="plus" x-cloak class="fixed inset-x-0 bottom-0 z-50 rounded-t-3xl bg-white p-4 pb-[calc(1rem+env(safe-area-inset-bottom))]" role="dialog" aria-label="{{ __('Plus d\'options') }}">
            <div class="mx-auto max-w-3xl">
                <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-trait"></div>
                <ul class="grid gap-1">
                    <li><a href="{{ route('marchand.ventes.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 font-medium hover:bg-voile"><x-icone nom="ventes" /> {{ __('Mes ventes') }}</a></li>
                    <li><a href="{{ route('marchand.argent') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 font-medium hover:bg-voile"><x-icone nom="solde" /> {{ __('Mon argent : paiements en ligne') }}</a></li>
                    <li><a href="{{ route('marchand.statistiques') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 font-medium hover:bg-voile"><x-icone nom="statistiques" /> {{ __('Statistiques') }}</a></li>
                    <li>
                        <a href="{{ route('marchand.annonces') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 font-medium hover:bg-voile"><x-icone nom="annonce" />
                            <span class="flex-1">{{ __('Annonces de la direction') }}</span>
                            @if ($annoncesNonLues > 0)<span class="rounded-full bg-piment px-2 text-sm font-bold text-white">{{ $annoncesNonLues }}</span>@endif
                        </a>
                    </li>
                    <li><a href="{{ route('marchand.fiche') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 font-medium hover:bg-voile"><x-icone nom="boutique" /> {{ __('Ma fiche et mon emplacement') }}</a></li>
                    <li><a href="{{ route('marchand.carte') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 font-medium hover:bg-voile"><x-icone nom="imprimer" /> {{ __('Ma carte à afficher, avec QR code') }}</a></li>
                    <li><a href="{{ route('vitrine', $marchand) }}" class="flex items-center gap-3 rounded-xl px-3 py-3 font-medium hover:bg-voile"><x-icone nom="marchandises" /> {{ __('Voir ma vitrine comme un client') }}</a></li>
                    <li><a href="{{ route('notifications') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 font-medium hover:bg-voile"><x-icone nom="cloche" /> {{ __('Notifications') }}</a></li>
                    <li>
                        <form method="post" action="{{ route('deconnexion') }}">
                            @csrf
                            <button class="flex w-full items-center gap-3 rounded-xl px-3 py-3 font-medium text-piment hover:bg-piment-pale"><x-icone nom="sortie" /> {{ __('Se déconnecter') }}</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    {{ $scripts ?? '' }}
</body>
</html>
