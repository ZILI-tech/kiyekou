<x-layouts.direction titre="Signalements" actif="signalements">
    <p class="max-w-prose text-cendre">Les marchands signalent les clients qui ne viennent pas retirer, laissent un faux numéro ou se comportent mal. Un numéro bloqué ne peut plus commander sur KIYèKOU.</p>

    <section class="mt-5" aria-labelledby="titre-a-traiter">
        <h2 id="titre-a-traiter" class="text-xl font-bold">À traiter ({{ $ouverts->count() }})</h2>
        @if ($ouverts->isEmpty())
            <p class="mt-2 rounded-2xl bg-white p-4 text-cendre">Aucun signalement à traiter.</p>
        @else
            <ul class="mt-3 grid max-w-3xl gap-3">
                @foreach ($ouverts as $s)
                    @php($h = $historiques[$s->telephone])
                    <li class="surface p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-titre text-xl font-bold">{{ tel($s->telephone) }}</p>
                                @if ($h['noms'])<p class="text-sm text-cendre">Noms donnés : {{ $h['noms'] }}</p>@endif
                            </div>
                            <span class="badge badge-piment">{{ $s->libelleMotif() }}</span>
                        </div>
                        <p class="mt-2 text-[0.95rem]">
                            Signalé par <a class="lien" href="{{ route('direction.marchands.show', $s->marchand) }}">{{ $s->marchand->nom_commercial }}</a>
                            le {{ $s->created_at->translatedFormat('j F à H\hi') }}@if ($s->commande), commande {{ $s->commande->code }}@endif.
                        </p>
                        @if ($s->details)<p class="mt-1 rounded-xl bg-voile p-3 text-[0.95rem]">« {{ $s->details }} »</p>@endif
                        <p class="mt-2 text-sm text-cendre">
                            Ce numéro : {{ $h['total'] }} commande{{ $h['total'] > 1 ? 's' : '' }}, {{ $h['remises'] }} remise{{ $h['remises'] > 1 ? 's' : '' }},
                            {{ $h['perdues'] }} annulée{{ $h['perdues'] > 1 ? 's' : '' }} ou expirée{{ $h['perdues'] > 1 ? 's' : '' }} ;
                            {{ $h['signalements'] }} signalement{{ $h['signalements'] > 1 ? 's' : '' }} en tout.
                        </p>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <form method="post" action="{{ route('direction.signalements.bloquer', $s) }}" class="grid gap-2" data-confirmer="Bloquer le {{ tel($s->telephone) }} ? Il ne pourra plus commander.">
                                @csrf
                                <label for="motif-{{ $s->id }}" class="etiquette mb-0 text-sm">Motif du blocage</label>
                                <input id="motif-{{ $s->id }}" name="motif" class="champ" maxlength="200" required value="{{ $s->libelleMotif() }}">
                                <button class="btn btn-piment btn-sm">Bloquer ce numéro</button>
                            </form>
                            <form method="post" action="{{ route('direction.signalements.classer', $s) }}" class="grid gap-2">
                                @csrf
                                <label for="decision-{{ $s->id }}" class="etiquette mb-0 text-sm">Note <span class="font-normal text-cendre">(facultatif)</span></label>
                                <input id="decision-{{ $s->id }}" name="decision" class="champ" maxlength="200" placeholder="Client venu le lendemain">
                                <button class="btn btn-contour btn-sm">Classer sans suite</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="mt-8 grid gap-5 lg:grid-cols-2" aria-label="Numéros bloqués">
        <div>
            <h2 class="text-xl font-bold">Numéros bloqués ({{ $bloques->count() }})</h2>
            @if ($bloques->isEmpty())
                <p class="mt-2 rounded-2xl bg-white p-4 text-cendre">Aucun numéro bloqué.</p>
            @else
                <ul class="surface mt-3 divide-y divide-trait">
                    @foreach ($bloques as $b)
                        <li class="flex items-start justify-between gap-3 px-4 py-3">
                            <span>
                                <span class="block font-semibold">{{ tel($b->telephone) }}</span>
                                <span class="block text-sm text-cendre">{{ $b->motif }}, le {{ $b->created_at->translatedFormat('j F Y') }}@if ($b->auteur) par {{ $b->auteur->nom_complet }}@endif</span>
                            </span>
                            <form method="post" action="{{ route('direction.numeros.debloquer', $b) }}" data-confirmer="Débloquer le {{ tel($b->telephone) }} ?">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-contour btn-sm">Débloquer</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
        <form method="post" action="{{ route('direction.numeros.bloquer') }}" class="surface grid content-start gap-3 p-5">
            @csrf
            <h2 class="text-lg font-bold">Bloquer un numéro</h2>
            <x-champ nom="telephone" libelle="Numéro du client" type="tel" inputmode="tel" requis placeholder="90 12 34 56" />
            <x-champ nom="motif" libelle="Motif" requis maxlength="200" />
            <div><button class="btn btn-piment">Bloquer</button></div>
        </form>
    </section>

    @if ($traites->isNotEmpty())
        <section class="mt-8" aria-labelledby="titre-traites">
            <h2 id="titre-traites" class="text-xl font-bold">Derniers signalements traités</h2>
            <div class="surface mt-3 overflow-x-auto">
                <table class="tableau">
                    <thead><tr><th scope="col">Numéro</th><th scope="col">Marchand</th><th scope="col">Motif</th><th scope="col">Décision</th><th scope="col">Le</th></tr></thead>
                    <tbody>
                        @foreach ($traites as $s)
                            <tr>
                                <td class="whitespace-nowrap">{{ tel($s->telephone) }}</td>
                                <td>{{ $s->marchand->nom_commercial }}</td>
                                <td>{{ $s->libelleMotif() }}</td>
                                <td>{{ $s->libelleStatut() }}@if ($s->decision) : {{ $s->decision }}@endif</td>
                                <td class="whitespace-nowrap text-sm">{{ $s->traite_le?->translatedFormat('j M Y') }}@if ($s->traitePar), {{ $s->traitePar->nom_complet }}@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-layouts.direction>
