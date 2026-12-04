@php
    $marche = \App\Models\Marche::courant();
    $pictogrammes = $marchand->categories->pluck('pictogramme')->filter()->unique()->take(4);
    $lienCourt = preg_replace('#^https?://#', '', $lien);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Carte de :nom', ['nom' => $marchand->nom_commercial]) }} – KIYèKOU</title>
    <link rel="icon" href="{{ asset('icone-192.png') }}" type="image/png">
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A6 portrait; margin: 0; }
        .carte { width: 105mm; min-height: 148mm; }
        .carte-qr svg { width: 100%; height: auto; display: block; }
        @media print {
            body { background: #fff !important; }
            .ecran { display: none !important; }
            .carte { box-shadow: none !important; border-radius: 0 !important; margin: 0 !important; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body class="min-h-dvh bg-fond py-6">
    <div class="ecran mx-auto mb-4 flex max-w-[105mm] flex-wrap gap-2 px-2">
        <a href="{{ $retour }}" class="btn btn-contour btn-sm"><x-icone nom="fleche-gauche" :taille="18" /> {{ __('Retour') }}</a>
        <button type="button" class="btn btn-mais btn-sm" onclick="window.print()"><x-icone nom="imprimer" :taille="18" /> {{ __('Imprimer la carte') }}</button>
        <p class="w-full text-sm text-cendre">{{ __('Format A6 : imprimez-la, plastifiez-la si possible, et accrochez-la bien en vue sur le point de vente.') }}</p>
    </div>

    <article class="carte mx-auto flex flex-col overflow-hidden rounded-2xl bg-white shadow-lg">
        <header class="bg-teinture px-6 pb-4 pt-5 text-white">
            <p class="font-titre text-2xl font-extrabold leading-none">KIYèKOU</p>
            <p class="mt-1 text-sm text-white/80">{{ $marche->nom }}@if ($marche->ville), {{ $marche->ville }}@endif</p>
        </header>
        <div class="flex flex-1 flex-col px-6 pt-5">
            @if ($pictogrammes->isNotEmpty())
                <p class="text-3xl leading-none" aria-hidden="true">{{ $pictogrammes->implode(' ') }}</p>
            @endif
            <h1 class="mt-2 font-titre text-[1.9rem] font-extrabold leading-[1.05]">{{ $marchand->nom_commercial }}</h1>
            <p class="mt-1 text-cendre">{{ $marchand->installation->libelle() }}@if ($marchand->emplacement()), {{ $marchand->emplacement() }}@endif</p>

            <div class="carte-qr mx-auto mt-4 w-[52mm] rounded-xl border-2 border-mais p-2">{!! $qr !!}</div>
            <p class="mt-3 text-center font-semibold leading-snug">{{ __('Scannez pour voir mes prix') }}<br>{{ __('et commander à l\'avance') }}</p>
            <p class="mt-1 text-center text-xs text-cendre">{{ $lienCourt }}</p>

            <div class="mt-auto pb-5 pt-4 text-sm">
                @if ($marchand->contact_public)
                    <p><span class="font-semibold">{{ __('Appel ou WhatsApp :') }}</span> {{ tel($marchand->whatsapp ?: $marchand->user->telephone) }}</p>
                @endif
                @if ($marchand->jours_presence)
                    <p><span class="font-semibold">{{ __('Présence :') }}</span> {{ mb_strtolower($marchand->joursLisibles()) }}@if ($marchand->horaires), {{ $marchand->horaires }}@endif</p>
                @endif
            </div>
        </div>
        <div class="h-2 bg-mais"></div>
    </article>
</body>
</html>
