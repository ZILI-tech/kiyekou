<x-layouts.direction titre="À valider" actif="validations">
    <section aria-labelledby="titre-inscriptions">
        <h2 id="titre-inscriptions" class="text-xl font-bold">Inscriptions en attente ({{ $inscriptions->count() }})</h2>
        @if ($inscriptions->isEmpty())
            <p class="mt-2 rounded-2xl bg-white p-4 text-cendre">Aucune inscription en attente.</p>
        @else
            <ul class="mt-3 grid gap-3 md:grid-cols-2">
                @foreach ($inscriptions as $m)
                    <li class="surface p-4">
                        <p class="font-semibold">{{ $m->nom_commercial }}</p>
                        <p class="text-sm text-cendre">{{ $m->user->nom_complet }}, {{ tel($m->user->telephone) }}</p>
                        <p class="text-sm">{{ $m->installation->libelle() }}, {{ $m->emplacement() }}</p>
                        <p class="text-sm">{{ $m->categories->pluck('nom')->implode(', ') }}</p>
                        <p class="mt-1 text-sm text-cendre">Inscrit {{ $m->created_at->diffForHumans() }}</p>
                        @if ($m->doublons->isNotEmpty())
                            <p class="mt-2 rounded-xl bg-mais-pale px-3 py-2 text-sm">
                                <span class="font-semibold">Doublon possible :</span>
                                @foreach ($m->doublons as $d)
                                    <a class="lien" href="{{ route('direction.marchands.show', $d) }}">{{ $d->nom_commercial }}</a> ({{ $d->user->nom_complet }}, {{ tel($d->user->telephone) }})@if (! $loop->last), @endif
                                @endforeach
                            </p>
                        @endif
                        <div class="mt-3 flex flex-wrap gap-2">
                            <form method="post" action="{{ route('direction.marchands.valider', $m) }}">
                                @csrf
                                <button class="btn btn-feuille btn-sm"><x-icone nom="valider" :taille="18" /> Valider</button>
                            </form>
                            <a href="{{ route('direction.marchands.show', $m) }}" class="btn btn-contour btn-sm">Voir la fiche et le plan</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="mt-8" aria-labelledby="titre-emplacements">
        <h2 id="titre-emplacements" class="text-xl font-bold">Changements d'emplacement ({{ $emplacements->count() }})</h2>
        @if ($emplacements->isEmpty())
            <p class="mt-2 rounded-2xl bg-white p-4 text-cendre">Aucun changement d'emplacement à vérifier.</p>
        @else
            <ul class="mt-3 grid gap-3 md:grid-cols-2">
                @foreach ($emplacements as $m)
                    <li class="surface p-4">
                        <p class="font-semibold">{{ $m->nom_commercial }}</p>
                        <p class="text-sm">Nouvel emplacement : {{ $m->emplacement() }}@if ($m->repere), {{ $m->repere }}@endif</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <form method="post" action="{{ route('direction.marchands.emplacement', $m) }}">
                                @csrf
                                <button class="btn btn-feuille btn-sm"><x-icone nom="valider" :taille="18" /> Valider l'emplacement</button>
                            </form>
                            <a href="{{ route('direction.marchands.show', $m) }}" class="btn btn-contour btn-sm">Voir sur le plan</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.direction>
