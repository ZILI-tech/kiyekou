@php
    $onglets = ['a-traduire' => 'À traduire', 'traduits' => 'Traduits', 'tous' => 'Tous'];
    // Les :mots du texte français, mis en valeur : ils doivent rester tels quels dans la traduction.
    $marquer = fn (string $texte) => preg_replace('/:([a-zA-Z_]+)/', '<span class="rounded bg-mais-pale px-1 font-mono text-[0.85em] text-encre">:$1</span>', e($texte));
@endphp
<x-layouts.direction :titre="'Traduire en '.$langue->nom" actif="langues">
    <p class="text-sm"><a href="{{ route('direction.langues.index') }}" class="lien">Toutes les langues</a></p>

    <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
        <div class="w-80 max-w-full">
            <div class="flex justify-between text-sm"><span>{{ $progression['faits'] }} textes traduits sur {{ $progression['total'] }}</span><span class="font-semibold">{{ $progression['pourcentage'] }} %</span></div>
            <div class="mt-1 h-2 overflow-hidden rounded-full bg-trait" role="progressbar" aria-valuenow="{{ $progression['pourcentage'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Avancement de la traduction">
                <div class="h-full rounded-full bg-teinture" style="width: {{ $progression['pourcentage'] }}%"></div>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('direction.langues.export', $langue) }}" class="btn btn-contour btn-sm"><x-icone nom="export" :taille="18" /> Fichier pour les traducteurs</a>
            <form method="post" action="{{ route('direction.langues.apercu', $langue) }}" target="_blank">
                @csrf
                <button class="btn btn-contour btn-sm"><x-icone nom="langue" :taille="18" /> Voir le site dans cette langue</button>
            </form>
        </div>
    </div>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <nav class="flex gap-1 rounded-2xl bg-white p-1" aria-label="Filtrer les textes">
            @foreach ($onglets as $cle => $libelle)
                <a href="{{ route('direction.langues.textes', [$langue, 'filtre' => $cle, 'q' => $recherche ?: null]) }}" @if ($filtre === $cle) aria-current="page" @endif
                    @class(['rounded-xl px-3 py-2 text-sm font-semibold', 'bg-teinture text-white' => $filtre === $cle, 'text-cendre hover:text-encre' => $filtre !== $cle])>{{ $libelle }}</a>
            @endforeach
        </nav>
        <form method="get" class="flex gap-2" role="search">
            <input type="hidden" name="filtre" value="{{ $filtre }}">
            <label for="q" class="sr-only">Chercher un texte</label>
            <input id="q" name="q" value="{{ $recherche }}" class="champ min-h-11 w-64 max-w-full" placeholder="Chercher un texte : panier, livreur…">
            <button class="btn btn-contour btn-sm">Chercher</button>
        </form>
    </div>

    <p class="mt-4 max-w-prose text-sm text-cendre">
        Les mots qui commencent par deux-points, comme <span class="rounded bg-mais-pale px-1 font-mono text-encre">:prix</span> ou <span class="rounded bg-mais-pale px-1 font-mono text-encre">:code</span>,
        sont remplacés à l'affichage par la bonne valeur : gardez-les tels quels, à la place qui convient dans la phrase. Un texte avec une barre « | » a deux formes : une seule chose, puis plusieurs.
        Laissez une case vide pour garder le français.
    </p>

    @if ($lignes->isEmpty())
        <div class="surface mt-5 p-6">
            <p class="font-semibold">{{ $filtre === 'a-traduire' && $recherche === '' ? 'Tous les textes sont traduits.' : 'Aucun texte ne correspond.' }}</p>
            @if ($filtre === 'a-traduire' && $recherche === '')
                <p class="mt-1 text-cendre">Relisez la langue sur le site, puis activez-la depuis la liste des langues.</p>
            @endif
        </div>
    @else
        <form method="post" action="{{ route('direction.langues.enregistrer', array_filter([$langue, 'filtre' => $filtre, 'q' => $recherche ?: null, 'page' => $lignes->currentPage() > 1 ? $lignes->currentPage() : null])) }}" class="mt-4 pb-24">
            @csrf
            <ol class="grid gap-2" start="{{ $lignes->firstItem() }}">
                @foreach ($lignes as $ligne)
                    @php($empreinte = sha1($ligne['cle']))
                    <li class="surface grid gap-3 p-3 md:grid-cols-2">
                        <div class="min-w-0">
                            <p class="whitespace-pre-line text-[0.95rem]" lang="fr">{!! $marquer($ligne['cle']) !!}</p>
                            <p class="mt-1 truncate text-xs text-cendre" title="{{ implode(', ', $ligne['fichiers']) }}">{{ collect($ligne['fichiers'])->map(fn ($f) => preg_replace('#^(resources/views/|app/)#', '', $f))->implode(', ') }}</p>
                        </div>
                        <div>
                            <label for="t-{{ $empreinte }}" class="sr-only">Traduction en {{ $langue->nom }}</label>
                            <textarea id="t-{{ $empreinte }}" name="traductions[{{ $empreinte }}]" lang="{{ $langue->code }}" rows="{{ max(1, min(5, (int) ceil(mb_strlen($ligne['cle']) / 55))) }}"
                                class="champ min-h-11 py-2 text-[0.95rem]" placeholder="Garder le français">{{ old('traductions.'.$empreinte, $ligne['traduction']) }}</textarea>
                            @error('traductions.'.$empreinte)<p class="erreur">{{ $message }}</p>@enderror
                        </div>
                    </li>
                @endforeach
            </ol>

            {{ $lignes->links('partials.pagination') }}

            <div class="fixed inset-x-0 bottom-0 z-30 border-t border-trait bg-white/95 px-4 py-3 lg:left-72">
                <div class="mx-auto flex max-w-5xl items-center justify-between gap-3">
                    <p class="text-sm text-cendre">Textes {{ $lignes->firstItem() }} à {{ $lignes->lastItem() }} sur {{ $lignes->total() }}. Enregistrez avant de changer de page.</p>
                    <button class="btn btn-primaire">Enregistrer cette page</button>
                </div>
            </div>
        </form>
    @endif
</x-layouts.direction>
