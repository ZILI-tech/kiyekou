<x-layouts.direction titre="Annonces aux marchands" actif="annonces">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <p class="max-w-prose text-cendre">Fermeture, réunion, information : l'annonce s'affiche en tête de l'espace des marchands visés, qui la marquent comme lue. Une annonce de fermeture peut aussi s'afficher aux clients sur l'accueil.</p>
        <a href="{{ route('direction.annonces.create') }}" class="btn btn-mais"><x-icone nom="plus" :taille="20" /> Nouvelle annonce</a>
    </div>

    @if ($annonces->isEmpty())
        <div class="surface mt-5 p-6">
            <p class="font-semibold">Aucune annonce pour l'instant.</p>
            <p class="mt-1 text-cendre">Prévenez les marchands d'une fermeture ou d'une réunion : ils la verront dès leur prochaine connexion.</p>
        </div>
    @else
        <ul class="mt-5 grid gap-3">
            @foreach ($annonces as $annonce)
                @php($enCours = $annonce->estEnCours())
                <li class="surface p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 max-w-prose">
                            <p class="flex flex-wrap items-center gap-2">
                                <span class="badge {{ $annonce->ton() }}">{{ $annonce->libelleType() }}</span>
                                @if ($enCours)
                                    <span class="text-sm font-semibold text-feuille">En cours</span>
                                @elseif ($annonce->debut_le->isFuture())
                                    <span class="text-sm font-semibold text-teinture">Programmée</span>
                                @else
                                    <span class="text-sm text-cendre">Terminée</span>
                                @endif
                                @if ($annonce->publique)<span class="text-sm text-cendre">Visible aussi par les clients</span>@endif
                            </p>
                            <h2 class="mt-1 text-lg font-bold">{{ $annonce->titre }}</h2>
                            <p class="mt-1 whitespace-pre-line">{{ $annonce->texte }}</p>
                            <p class="mt-2 text-sm text-cendre">
                                Du {{ $annonce->debut_le->translatedFormat('j F Y') }}{{ $annonce->fin_le ? ' au '.$annonce->fin_le->translatedFormat('j F Y') : ', sans date de fin' }}.
                                {{ $annonce->zone ? 'Marchands de la zone '.$annonce->zone->nom : 'Tous les marchands' }}{{ $annonce->par_sms ? ', aussi par SMS' : '' }}.
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="font-titre text-2xl font-bold">{{ $annonce->lectures_count }}<span class="text-base font-normal text-cendre"> / {{ $annonce->visees }}</span></p>
                            <p class="text-sm text-cendre">marchands l'ont lue</p>
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-2">
                        <a href="{{ route('direction.annonces.edit', $annonce) }}" class="lien text-sm">Modifier</a>
                        <form method="post" action="{{ route('direction.annonces.destroy', $annonce) }}" data-confirmer="Retirer l'annonce « {{ $annonce->titre }} » ? Les marchands ne la verront plus.">
                            @csrf @method('DELETE')
                            <button class="text-sm font-semibold text-piment underline underline-offset-2">Retirer</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-4">{{ $annonces->links() }}</div>
    @endif
</x-layouts.direction>
