@use('App\Enums\StatutMarchand')
@use('App\Enums\StatutCommande')
<x-layouts.direction :titre="$marchand->nom_commercial" actif="marchands">
    <x-slot:tete>@vite('resources/js/carte.js')</x-slot:tete>

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-cendre">{{ $marchand->user->nom_complet }}, {{ mb_strtolower($marchand->sexe->revendeur()) }}</p>
            <p class="mt-1 flex flex-wrap gap-1.5">
                <span class="badge {{ $marchand->statut->ton() }}">{{ $marchand->statut->libelle() }}</span>
                @if ($marchand->emplacement_a_valider)<span class="badge badge-mais">Nouvel emplacement à valider</span>@endif
            </p>
            @if ($marchand->motif_statut)<p class="mt-1 text-sm">Motif : {{ $marchand->motif_statut }}</p>@endif
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('agent.marchands.edit', $marchand) }}" class="btn btn-contour btn-sm"><x-icone nom="modifier" :taille="18" /> Corriger la fiche</a>
            <a href="{{ route('agent.marchandises.index', $marchand) }}" class="btn btn-contour btn-sm"><x-icone nom="marchandises" :taille="18" /> Marchandises</a>
            <a href="{{ route('vitrine', $marchand) }}" class="btn btn-contour btn-sm">Voir la vitrine</a>
            <a href="{{ route('agent.carte', $marchand) }}" class="btn btn-contour btn-sm" target="_blank"><x-icone nom="imprimer" :taille="18" /> Carte à imprimer</a>
        </div>
    </div>

    @if ($doublons->isNotEmpty())
        <p class="mt-4 rounded-xl bg-mais-pale px-4 py-3">
            <span class="font-semibold">Doublon possible dans la même zone :</span>
            @foreach ($doublons as $d)
                <a class="lien" href="{{ route('direction.marchands.show', $d) }}">{{ $d->nom_commercial }}</a> ({{ $d->user->nom_complet }}, {{ tel($d->user->telephone) }}, {{ mb_strtolower($d->statut->libelle()) }})@if (! $loop->last), @endif
            @endforeach
        </p>
    @endif

    {{-- Décisions de la direction (INS-06, DIR-04) --}}
    <section class="surface mt-5 p-4" aria-labelledby="titre-decision">
        <h2 id="titre-decision" class="font-semibold">Décision</h2>
        <div class="mt-3 flex flex-wrap items-start gap-3">
            @if (in_array($marchand->statut, [StatutMarchand::EnAttente, StatutMarchand::Refuse], true))
                <form method="post" action="{{ route('direction.marchands.valider', $marchand) }}">
                    @csrf
                    <button class="btn btn-feuille"><x-icone nom="valider" /> Valider la fiche</button>
                </form>
            @endif
            @if ($marchand->statut === StatutMarchand::Suspendu)
                <form method="post" action="{{ route('direction.marchands.reactiver', $marchand) }}">
                    @csrf
                    <button class="btn btn-feuille">Réactiver</button>
                </form>
            @endif
            @if ($marchand->emplacement_a_valider && $marchand->statut === StatutMarchand::Actif)
                <form method="post" action="{{ route('direction.marchands.emplacement', $marchand) }}">
                    @csrf
                    <button class="btn btn-feuille"><x-icone nom="plan" /> Valider le nouvel emplacement</button>
                </form>
            @endif
            @if ($marchand->statut === StatutMarchand::EnAttente)
                <details class="rounded-xl border border-trait p-3">
                    <summary class="cursor-pointer font-semibold text-piment">Refuser</summary>
                    <form method="post" action="{{ route('direction.marchands.refuser', $marchand) }}" class="mt-2 grid gap-2">
                        @csrf
                        <x-champ nom="motif" libelle="Motif, visible par le marchand" requis maxlength="200" id="motif-refus" />
                        <button class="btn btn-piment">Refuser l'inscription</button>
                    </form>
                </details>
            @endif
            @if ($marchand->statut === StatutMarchand::Actif)
                <details class="rounded-xl border border-trait p-3">
                    <summary class="cursor-pointer font-semibold text-piment">Suspendre</summary>
                    <form method="post" action="{{ route('direction.marchands.suspendre', $marchand) }}" class="mt-2 grid gap-2" data-confirmer="Suspendre {{ $marchand->nom_commercial }} ? Sa vitrine disparaîtra et il ne recevra plus de commandes.">
                        @csrf
                        <x-champ nom="motif" libelle="Motif, visible par le marchand" requis maxlength="200" id="motif-suspension" />
                        <button class="btn btn-piment">Suspendre le marchand</button>
                    </form>
                </details>
            @endif
            <form method="post" action="{{ route('direction.marchands.code', $marchand) }}" data-confirmer="Créer un nouveau code secret pour {{ $marchand->nom_commercial }} ? L'ancien ne fonctionnera plus." class="ml-auto">
                @csrf
                <button class="btn btn-contour">Nouveau code secret</button>
            </form>
        </div>
    </section>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <section class="surface overflow-hidden" aria-labelledby="titre-emplacement">
            <div data-carte="point" data-lat="{{ $marchand->latitude }}" data-lng="{{ $marchand->longitude }}" data-pictogramme="{{ $marchand->categories->first()?->pictogramme }}" class="h-56 w-full bg-voile"></div>
            <div class="p-4">
                <h2 id="titre-emplacement" class="font-semibold">Emplacement</h2>
                <p>{{ $marchand->installation->libelle() }}, {{ $marchand->emplacement() }}</p>
                @if ($marchand->repere)<p class="text-cendre">{{ $marchand->repere }}</p>@endif
                <p class="mt-1 text-sm text-cendre">GPS {{ number_format($marchand->latitude, 6, '.', '') }}, {{ number_format($marchand->longitude, 6, '.', '') }}@if ($marchand->precision_gps) (à {{ $marchand->precision_gps }} m près)@endif</p>
                @if ($marchand->photo_emplacement)
                    <img src="{{ photo_url($marchand->photo_emplacement) }}" alt="Photo du point de vente" class="mt-3 max-h-56 rounded-xl object-cover">
                @endif
            </div>
        </section>

        <section class="surface p-4" aria-labelledby="titre-fiche">
            <h2 id="titre-fiche" class="font-semibold">Fiche</h2>
            <dl class="mt-2 grid gap-2 text-[0.95rem]">
                <div class="grid grid-cols-[9rem_1fr] gap-2"><dt class="text-cendre">Téléphone</dt><dd>{{ tel($marchand->user->telephone) }}</dd></div>
                @if ($marchand->whatsapp)<div class="grid grid-cols-[9rem_1fr] gap-2"><dt class="text-cendre">WhatsApp</dt><dd>{{ tel($marchand->whatsapp) }}</dd></div>@endif
                <div class="grid grid-cols-[9rem_1fr] gap-2"><dt class="text-cendre">Secteurs</dt><dd>{{ $marchand->secteurs->pluck('nom')->implode(', ') }}</dd></div>
                <div class="grid grid-cols-[9rem_1fr] gap-2"><dt class="text-cendre">Types</dt><dd>{{ $marchand->types->pluck('nom')->implode(', ') }}</dd></div>
                <div class="grid grid-cols-[9rem_1fr] gap-2"><dt class="text-cendre">Catégories</dt><dd>{{ $marchand->categories->pluck('nom')->implode(', ') }}</dd></div>
                @if ($marchand->je_vends_aussi)<div class="grid grid-cols-[9rem_1fr] gap-2"><dt class="text-cendre">Vend aussi</dt><dd>{{ $marchand->je_vends_aussi }}</dd></div>@endif
                <div class="grid grid-cols-[9rem_1fr] gap-2"><dt class="text-cendre">Présence</dt><dd>{{ $marchand->joursLisibles() ?: 'Non précisée' }}@if ($marchand->horaires), {{ $marchand->horaires }}@endif</dd></div>
                @if ($marchand->nif)<div class="grid grid-cols-[9rem_1fr] gap-2"><dt class="text-cendre">NIF</dt><dd>{{ $marchand->nif }}</dd></div>@endif
                @if ($marchand->numero_attribue)<div class="grid grid-cols-[9rem_1fr] gap-2"><dt class="text-cendre">N° attribué</dt><dd>{{ $marchand->numero_attribue }}</dd></div>@endif
                <div class="grid grid-cols-[9rem_1fr] gap-2"><dt class="text-cendre">Inscription</dt><dd>{{ $marchand->created_at->translatedFormat('j F Y') }}, {{ $marchand->inscripteur ? 'par '.$marchand->inscripteur->nom_complet : 'par le marchand' }}</dd></div>
                @if ($marchand->valide_le)<div class="grid grid-cols-[9rem_1fr] gap-2"><dt class="text-cendre">Validation</dt><dd>{{ $marchand->valide_le->translatedFormat('j F Y') }}@if ($marchand->validateur), par {{ $marchand->validateur->nom_complet }}@endif</dd></div>@endif
            </dl>
            <dl class="mt-4 grid grid-cols-3 gap-3 border-t border-trait pt-3 text-center">
                <div><dt class="text-sm text-cendre">Commandes ouvertes</dt><dd class="font-titre text-2xl font-bold">{{ collect(StatutCommande::ouverts())->sum(fn ($s) => $commandes[$s->value] ?? 0) }}</dd></div>
                <div><dt class="text-sm text-cendre">Commandes remises</dt><dd class="font-titre text-2xl font-bold">{{ $commandes[StatutCommande::Livree->value] ?? 0 }}</dd></div>
                <div><dt class="text-sm text-cendre">Ventes sur 30 jours</dt><dd class="prix text-xl">{{ fcfa($ventesMois) }}</dd></div>
                <div><dt class="text-sm text-cendre">Vues de la vitrine, 30 jours</dt><dd class="font-titre text-2xl font-bold">{{ (int) $visibilite->vues }}</dd></div>
                <div><dt class="text-sm text-cendre">Apparitions dans la recherche</dt><dd class="font-titre text-2xl font-bold">{{ (int) $visibilite->apparitions }}</dd></div>
                <div class="col-span-2">
                    <dt class="text-sm text-cendre">Ventes en ligne à lui reverser</dt>
                    <dd class="flex flex-wrap items-baseline gap-x-3"><span class="prix text-xl">{{ fcfa(max(0, $marchand->solde())) }}</span>
                        @if ($marchand->solde() > 0)<a href="{{ route('direction.reversements.index') }}" class="lien text-sm">Reverser</a>@endif
                    </dd>
                </div>
            </dl>
        </section>
    </div>

    <section class="surface mt-4 p-4" aria-labelledby="titre-marchandises">
        <h2 id="titre-marchandises" class="font-semibold">Marchandises ({{ $marchandises->count() }})</h2>
        @if ($marchandises->isEmpty())
            <p class="mt-2 text-cendre">Aucune marchandise affichée.</p>
        @else
            <div class="mt-2 overflow-x-auto">
                <table class="tableau">
                    <thead><tr><th scope="col">Désignation</th><th scope="col">Catégorie</th><th scope="col" class="text-right">Prix</th><th scope="col" class="text-right">Stock</th><th scope="col">État</th></tr></thead>
                    <tbody>
                        @foreach ($marchandises as $m)
                            <tr>
                                <td>{{ $m->designation }}</td>
                                <td class="text-sm">{{ $m->categorie->nom }}</td>
                                <td class="whitespace-nowrap text-right">{{ fcfa($m->prix) }} le {{ $m->unite->nom }}@if ($m->prixAConfirmer())<span class="badge badge-mais ml-1">à confirmer</span>@endif</td>
                                <td class="text-right">{{ $m->quantite !== null ? qte($m->quantite) : '' }}</td>
                                <td>{{ $m->disponible ? 'Disponible' : 'Épuisé' }}{{ $m->visible ? '' : ', masquée' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="surface mt-4 p-4" aria-labelledby="titre-journal">
        <h2 id="titre-journal" class="font-semibold">Journal de la fiche</h2>
        <ul class="mt-2 grid gap-1.5 text-[0.95rem]">
            @forelse ($journal as $entree)
                <li><span class="text-cendre">{{ $entree->created_at->translatedFormat('j M Y, H\hi') }}</span> · {{ $entree->description }}@if ($entree->user), par {{ $entree->user->nom_complet }}@endif</li>
            @empty
                <li class="text-cendre">Aucune action enregistrée.</li>
            @endforelse
        </ul>
    </section>
</x-layouts.direction>
