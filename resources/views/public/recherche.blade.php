<x-layouts.public :titre="$q !== '' ? 'Recherche : '.$q : 'Recherche'">
    <form method="get" action="{{ route('recherche') }}" class="mb-5">
        <input type="hidden" name="q" value="{{ $q }}">
        <input type="hidden" name="lat" value="{{ $lat }}">
        <input type="hidden" name="lng" value="{{ $lng }}">
        <input type="hidden" name="tri" value="{{ $tri }}">

        <details class="surface p-4" @if (request()->hasAny(['categorie', 'zone', 'installation', 'vente', 'ppn', 'present'])) open @endif>
            <summary class="cursor-pointer font-semibold">Affiner la recherche</summary>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="r-categorie" class="etiquette">Catégorie</label>
                    <select id="r-categorie" name="categorie" class="champ">
                        <option value="">Toutes</option>
                        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('categorie') == $c->id)>{{ $c->nom }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="r-zone" class="etiquette">Zone du marché</label>
                    <select id="r-zone" name="zone" class="champ">
                        <option value="">Toutes</option>
                        @foreach ($zones as $z)<option value="{{ $z->id }}" @selected(request('zone') == $z->id)>{{ $z->nom }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="r-installation" class="etiquette">Type de point de vente</label>
                    <select id="r-installation" name="installation" class="champ">
                        <option value="">Tous</option>
                        @foreach ($installations as $i)<option value="{{ $i->value }}" @selected(request('installation') === $i->value)>{{ $i->libelle() }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="r-vente" class="etiquette">Mode de vente</label>
                    <select id="r-vente" name="vente" class="champ">
                        <option value="">Tous</option>
                        @foreach ($typesVente as $t)<option value="{{ $t->id }}" @selected(request('vente') == $t->id)>{{ $t->nom }}</option>@endforeach
                    </select>
                </div>
                <label class="case sm:col-span-2">
                    <input type="checkbox" name="ppn" value="1" @checked(request()->boolean('ppn'))>
                    Seulement les produits de première nécessité
                </label>
                <label class="case sm:col-span-2">
                    <input type="checkbox" name="present" value="1" @checked(request()->boolean('present'))>
                    Seulement les marchands présents aujourd'hui
                </label>
                <div class="sm:col-span-2"><button class="btn btn-primaire">Appliquer</button></div>
            </div>
        </details>
    </form>

    @if (! $actif)
        <h1 class="text-2xl font-bold">Que cherchez-vous ?</h1>
        <p class="mt-1 text-cendre">Tapez un produit dans la barre en haut : riz, tomate, pagne, ciment… Vous verrez qui le vend, à quel prix et où.</p>
        @if ($frequentes->isNotEmpty())
            <section class="mt-6" aria-labelledby="titre-frequentes">
                <h2 id="titre-frequentes" class="text-lg font-bold">Souvent cherchés au marché</h2>
                <ul class="mt-2 flex flex-wrap gap-2">
                    @foreach ($frequentes as $frequente)
                        <li><a href="{{ route('recherche', ['q' => $frequente->libelle]) }}" class="puce">{{ $frequente->libelle }}</a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    @else
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">
                    @if ($q !== '')« {{ $q }} »@else Résultats @endif
                </h1>
                <p class="text-cendre">
                    @if ($marchandises->isEmpty())
                        Aucun marchand n'affiche ce produit avec un prix.
                    @else
                        {{ $marchandises->count() }} {{ $marchandises->count() > 1 ? 'offres trouvées' : 'offre trouvée' }}@if ($marchandises->count() > 1),
                        {{ match ($tri) { 'proximite' => 'les plus proches d\'abord', 'kilo' => 'les moins chères au kilo ou au litre d\'abord', default => 'les moins chères d\'abord' } }}@endif
                    @endif
                </p>
            </div>
            @if ($marchandises->count() > 1)
                <form method="get" action="{{ route('recherche') }}" class="flex flex-wrap gap-2">
                    @foreach (request()->except(['lat', 'lng', 'tri']) as $nom => $valeur)
                        <input type="hidden" name="{{ $nom }}" value="{{ $valeur }}">
                    @endforeach
                    <input type="hidden" name="lat" value="">
                    <input type="hidden" name="lng" value="">
                    @if ($tri !== 'prix')
                        <button class="btn btn-contour btn-sm" name="tri" value="prix">Moins chères</button>
                    @endif
                    @if ($tri !== 'kilo' && $comparables > 1)
                        <button class="btn btn-contour btn-sm" name="tri" value="kilo">Prix au kilo</button>
                    @endif
                    @if ($tri !== 'proximite')
                        <input type="hidden" name="tri" value="prix" disabled data-tri-proximite>
                        <button type="button" class="btn btn-contour btn-sm" data-proximite="#etat-position"><x-icone nom="position" :taille="18" /> Les plus proches</button>
                    @endif
                </form>
            @endif
        </div>
        <p id="etat-position" class="mt-1 text-sm text-cendre" aria-live="polite"></p>

        @if ($marchandises->isNotEmpty())
            <ul class="mt-4 grid gap-3">
                @foreach ($marchandises as $marchandise)
                    <x-offre :marchandise="$marchandise" :distance="$marchandise->distance ?? null" />
                @endforeach
            </ul>
        @endif

        @if ($autresMarchands->isNotEmpty())
            <section class="mt-8" aria-labelledby="titre-autres">
                <h2 id="titre-autres" class="text-xl font-bold">Marchands qui peuvent en avoir</h2>
                <p class="text-cendre">Ils n'affichent pas ce produit mais leur rayon s'en approche. Commandez-le par une liste libre : le marchand vous donnera son prix.</p>
                <ul class="mt-3 grid gap-2">
                    @foreach ($autresMarchands as $marchand)
                        <li class="grid gap-1.5">
                            <x-carte-marchand :marchand="$marchand" />
                            <a href="{{ route('commande.creer', ['marchand' => $marchand, 'libre' => $q]) }}" class="btn btn-contour btn-sm w-full">Commander « {{ $q }} » par liste libre</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($marchandises->isEmpty() && $autresMarchands->isEmpty())
            <div class="mt-5 rounded-2xl bg-voile p-5">
                <p class="font-semibold">Aucun marchand n'affiche ce produit pour l'instant.</p>
                <p class="mt-1">Essayez un autre mot (« igname » plutôt que « ignames du nord »), ou parcourez les <a class="lien" href="{{ route('categories.index') }}">catégories</a>.</p>
            </div>
        @endif
    @endif
</x-layouts.public>
