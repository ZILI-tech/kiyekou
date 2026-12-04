@props(['titre' => null, 'actif' => null])
@php
    $user = auth()->user();
    $aValider = \App\Models\Marchand::where('statut', 'en_attente')->count()
        + \App\Models\Marchand::where('emplacement_a_valider', true)->where('statut', '!=', 'en_attente')->count();
    $nonLues = $user->unreadNotifications()->count();
    $signalements = \App\Models\Signalement::where('statut', 'ouvert')->count();
    $remboursements = \App\Models\Remboursement::where('statut', 'a_faire')->count();
    $badges = ['validations' => $aValider, 'signalements' => $signalements, 'remboursements' => $remboursements];
    // Menu en groupes : marchands, argent et livraisons, prix, administration.
    $groupes = [
        null => [
            ['tableau', route('direction.tableau'), 'Tableau de bord', 'tableau'],
            ['validations', route('direction.validations'), 'À valider', 'validations'],
        ],
        'Marchands' => [
            ['marchands', route('direction.marchands.index'), 'Marchands', 'boutique'],
            ['recensement', route('agent.marchands.create'), 'Inscrire un marchand', 'recensement'],
            ['carte', route('direction.carte'), 'Carte', 'carte'],
            ['signalements', route('direction.signalements.index'), 'Signalements', 'drapeau'],
            ['annonces', route('direction.annonces.index'), 'Annonces aux marchands', 'annonce'],
        ],
        'Argent et livraisons' => array_values(array_filter([
            ['paiements', route('direction.paiements.index'), 'Paiements', 'paiement'],
            ['reversements', route('direction.reversements.index'), 'Reversements', 'solde'],
            ['remboursements', route('direction.remboursements.index'), 'Remboursements', 'ventes'],
            \Illuminate\Support\Facades\Route::has('direction.livraisons.index') ? ['livraisons', route('direction.livraisons.index'), 'Livraisons', 'livraison'] : null,
        ])),
        'Prix et recherche' => [
            ['prix', route('direction.prix.index'), 'Prix de première nécessité', 'prix'],
            ['plats', route('direction.plats.index'), 'Fiches plats', 'budget'],
            ['synonymes', route('direction.synonymes.index'), 'Synonymes', 'chercher'],
            ['listes', route('direction.listes.index', 'categories'), 'Listes de classement', 'liste'],
        ],
        'Administration' => array_values(array_filter([
            ['comptes', route('direction.comptes.index'), 'Comptes et équipes', 'comptes'],
            ['parametres', route('direction.parametres'), 'Paramètres du marché', 'reglages'],
            ['sms', route('direction.sms.index'), 'SMS', 'sms'],
            \Illuminate\Support\Facades\Route::has('direction.langues.index') ? ['langues', route('direction.langues.index'), 'Langues', 'langue'] : null,
            ['exports', route('direction.exports'), 'Exports', 'export'],
            ['journal', route('direction.journal'), 'Journal', 'journal'],
        ])),
    ];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#2a3a86">
    <title>{{ $titre ? $titre.' – ' : '' }}Direction du marché – KIYèKOU</title>
    <link rel="icon" href="{{ asset('icone-192.png') }}" type="image/png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $tete ?? '' }}
</head>
<body class="min-h-dvh bg-fond" x-data="{ menu: false }">
    <x-reseau />
    <header class="sticky top-0 z-30 flex items-center gap-2 bg-teinture px-4 py-3 text-white lg:hidden">
        <button type="button" @click="menu = true" class="-ml-2 grid h-11 w-11 place-items-center rounded-full hover:bg-white/10" aria-label="Ouvrir le menu">
            <x-icone nom="menu" />
        </button>
        <p class="font-titre text-lg font-bold">{{ $titre ?? 'Direction du marché' }}</p>
    </header>

    <div x-show="menu" x-cloak class="fixed inset-0 z-40 bg-encre/40 lg:hidden" @click="menu = false"></div>
    <aside :class="menu ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col overflow-y-auto bg-teinture text-white transition-transform lg:translate-x-0">
        <div class="px-5 pb-4 pt-5">
            <p class="font-titre text-2xl font-extrabold leading-none">KIYèKOU</p>
            <p class="mt-1 text-sm text-white/70">{{ \App\Models\Marche::courant()->nom }}</p>
        </div>
        <nav class="flex-1 px-3" aria-label="Espace direction">
            @foreach ($groupes as $groupe => $menu)
                @if ($groupe)
                    <p class="mb-1 mt-4 px-3 text-sm font-semibold text-white/55">{{ $groupe }}</p>
                @endif
                <ul class="grid gap-px">
                    @foreach ($menu as [$cle, $url, $libelle, $icone])
                        <li>
                            <a href="{{ $url }}" @if ($actif === $cle) aria-current="page" @endif
                                @class(['flex items-center gap-3 rounded-xl px-3 py-1.5 font-medium', 'bg-white text-teinture' => $actif === $cle, 'text-white/85 hover:bg-white/10' => $actif !== $cle])>
                                <x-icone :nom="$icone" :taille="20" />
                                <span class="flex-1">{{ $libelle }}</span>
                                @if (($badges[$cle] ?? 0) > 0)
                                    <span class="rounded-full bg-mais px-2 text-sm font-bold text-encre">{{ $badges[$cle] }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>
        <div class="border-t border-white/15 px-3 py-3">
            <a href="{{ route('notifications') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-white/85 hover:bg-white/10">
                <x-icone nom="cloche" :taille="20" /> Notifications
                @if ($nonLues > 0)<span class="ml-auto rounded-full bg-mais px-2 text-sm font-bold text-encre">{{ $nonLues }}</span>@endif
            </a>
            <a href="{{ route('accueil') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-white/85 hover:bg-white/10">
                <x-icone nom="accueil" :taille="20" /> Voir le site public
            </a>
            <form method="post" action="{{ route('deconnexion') }}">
                @csrf
                <button class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-white/85 hover:bg-white/10"><x-icone nom="sortie" :taille="20" /> Se déconnecter</button>
            </form>
            <p class="px-3 pt-2 text-sm text-white/60">{{ $user->nom_complet }}</p>
        </div>
    </aside>

    <main id="contenu" class="px-4 py-6 lg:ml-72 lg:px-10">
        <div class="mx-auto max-w-6xl">
            @if ($titre)
                <h1 class="mb-5 hidden text-3xl font-bold lg:block">{{ $titre }}</h1>
            @endif
            <x-alertes />
            {{ $slot }}
        </div>
    </main>
    {{ $scripts ?? '' }}
</body>
</html>
