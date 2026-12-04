<x-layouts.public :titre="$marchand->nom_commercial" :description="$marchand->nom_commercial.' : '.$marchand->installation->libelle().', '.$marchand->emplacement()">
    <x-slot:tete>@vite('resources/js/carte.js')</x-slot:tete>

    @unless ($marchand->estActif())
        <p class="mb-4 rounded-xl bg-mais-pale px-4 py-3 font-medium">{{ __('Aperçu : cette vitrine n\'est pas encore visible des clients (:statut).', ['statut' => mb_strtolower($marchand->statut->libelle())]) }}</p>
    @endunless

    <section class="flex items-start gap-4">
        @if ($marchand->photo)
            <img src="{{ photo_url($marchand->photo) }}" alt="" class="h-20 w-20 flex-none rounded-2xl object-cover">
        @else
            <span class="grid h-20 w-20 flex-none place-items-center rounded-2xl bg-voile font-titre text-2xl font-bold text-teinture" aria-hidden="true">{{ $marchand->initiales() }}</span>
        @endif
        <div class="min-w-0">
            <h1 class="text-[1.75rem] font-bold">{{ $marchand->nom_commercial }}</h1>
            <p class="text-cendre">{{ $marchand->installation->libelle() }}, {{ $marchand->user->prenoms }} {{ $marchand->user->nom }}</p>
            <x-presence :marchand="$marchand" class="mt-1" />
            <ul class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($marchand->categories as $categorie)
                    <li><a href="{{ route('categories.show', $categorie) }}" class="badge badge-teinture">{{ $categorie->nom }}</a></li>
                @endforeach
                @foreach ($marchand->typesDeFamille(\App\Enums\FamilleType::Vente) as $type)
                    <li class="badge badge-cendre">{{ $type->nom }}</li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="surface mt-5 overflow-hidden" aria-labelledby="titre-emplacement">
        <div data-carte="point" data-lat="{{ $marchand->latitude }}" data-lng="{{ $marchand->longitude }}"
            data-pictogramme="{{ $marchand->categories->first()?->pictogramme }}" class="h-48 w-full bg-voile"
            role="img" aria-label="{{ __('Emplacement de :nom sur le plan du marché', ['nom' => $marchand->nom_commercial]) }}"></div>
        <div class="p-4">
            <h2 id="titre-emplacement" class="font-semibold">{{ __('Où le trouver') }}</h2>
            <p>{{ $marchand->emplacement() }}</p>
            @if ($marchand->repere)<p class="text-cendre">{{ $marchand->repere }}</p>@endif
            @if ($marchand->jours_presence)
                <p class="mt-2 text-sm"><span class="font-semibold">{{ __('Présence :') }}</span> {{ $marchand->joursLisibles() }}@if ($marchand->horaires), {{ $marchand->horaires }}@endif</p>
            @endif
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ $marchand->itineraireUrl() }}" class="btn btn-contour btn-sm" target="_blank" rel="noopener"><x-icone nom="itineraire" :taille="18" /> {{ __('Itinéraire') }}</a>
                @if ($marchand->contact_public)
                    <a href="tel:+{{ tel_international($marchand->user->telephone) }}" class="btn btn-contour btn-sm"><x-icone nom="telephone" :taille="18" /> {{ __('Appeler') }}</a>
                    @if ($marchand->whatsapp)
                        <a href="https://wa.me/{{ tel_international($marchand->whatsapp) }}" class="btn btn-contour btn-sm" target="_blank" rel="noopener"><x-icone nom="message" :taille="18" /> WhatsApp</a>
                    @endif
                @endif
            </div>
        </div>
    </section>

    <section class="mt-6" aria-labelledby="titre-marchandises">
        <div class="flex items-baseline justify-between gap-3">
            <h2 id="titre-marchandises" class="text-xl font-bold">{{ __('Marchandises') }}</h2>
            <span class="text-sm text-cendre">{{ __('Prix affichés par le marchand') }}</span>
        </div>

        @forelse ($marchandises as $nomCategorie => $articles)
            <h3 class="mt-4 text-sm font-semibold text-cendre">{{ $nomCategorie }}</h3>
            <ul class="surface mt-1 divide-y divide-trait">
                @foreach ($articles as $article)
                    <li class="flex items-center gap-3 px-4 py-3 {{ $article->disponible ? '' : 'opacity-60' }}">
                        @if ($article->photo)
                            <img src="{{ photo_url($article->photo) }}" alt="" loading="lazy" class="h-12 w-12 flex-none rounded-lg object-cover">
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $article->designation }}</p>
                            @if (! $article->disponible)
                                <span class="badge badge-cendre">{{ __('Épuisé') }}</span>
                            @elseif ($article->description)
                                <p class="text-sm text-cendre">{{ $article->description }}</p>
                            @endif
                        </div>
                        <p class="text-right">
                            <span class="prix block text-lg">{{ fcfa($article->prix) }}</span>
                            <span class="text-sm text-cendre">{{ __('le :unite', ['unite' => $article->unite->nom]) }}</span>
                            @if ($reference = $article->prixReferenceTexte())
                                <span class="block text-sm font-semibold text-encre">{{ $reference }}</span>
                            @endif
                            @if ($article->disponible && $article->prixAConfirmer())
                                <span class="badge badge-mais mt-1">{{ __('Prix à confirmer') }}</span>
                            @endif
                        </p>
                    </li>
                @endforeach
            </ul>
        @empty
            <p class="mt-3 rounded-2xl bg-voile p-4">{{ __('Ce marchand n\'a pas encore affiché ses marchandises. Vous pouvez quand même lui commander ce qu\'il vend avec une liste libre.') }}</p>
        @endforelse

        @if ($marchand->je_vends_aussi)
            <div class="mt-4 rounded-2xl bg-voile p-4">
                <p class="font-semibold">{{ __('Vend aussi') }}</p>
                <p>{{ $marchand->je_vends_aussi }}</p>
            </div>
        @endif
    </section>

    @if ($marchand->estActif())
        <div class="sticky bottom-20 z-10 mt-6 md:bottom-4">
            <a href="{{ route('commande.creer', $marchand) }}" class="btn btn-mais w-full text-lg shadow-lg">{{ __('Commander chez :nom', ['nom' => $marchand->nom_commercial]) }}</a>
        </div>
    @endif
</x-layouts.public>
