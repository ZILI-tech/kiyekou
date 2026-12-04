@use('App\Models\Reversement')
<x-layouts.direction titre="Reversements aux marchands" actif="reversements">
    <p class="max-w-prose text-cendre">Les ventes payées en ligne arrivent sur le compte du marché. À la remise au client, chaque vente s'inscrit au compte du marchand ; envoyez-lui l'argent par Mixx by Yas, Flooz ou en espèces, puis notez le reversement ici : son compte baisse d'autant et il est prévenu par SMS.</p>

    <section class="mt-5" aria-labelledby="titre-a-reverser">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 id="titre-a-reverser" class="text-xl font-bold">À reverser : {{ fcfa($total) }}</h2>
            <a href="{{ route('direction.reversements.export') }}" class="lien text-sm">Exporter les reversements pour Excel</a>
        </div>
        @if ($marchands->isEmpty())
            <p class="surface mt-3 p-5 text-cendre">Aucun marchand n'attend d'argent pour l'instant.</p>
        @else
            <ul class="mt-3 grid gap-3">
                @foreach ($marchands as $marchand)
                    @php($du = (int) $marchand->mouvements_sum_montant)
                    <li class="surface p-4" x-data="{ ouvert: {{ (int) old('marchand_id') === $marchand->id ? 'true' : 'false' }} }">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('direction.marchands.show', $marchand) }}" class="font-semibold underline-offset-2 hover:underline">{{ $marchand->nom_commercial }}</a>
                                <p class="text-sm text-cendre">
                                    @if ($marchand->numero_paiement)
                                        Reçoit sur {{ \App\Models\Paiement::RESEAUX[$marchand->reseau_paiement] ?? '' }} {{ tel($marchand->numero_paiement) }}
                                    @else
                                        N'a pas indiqué de numéro : {{ tel($marchand->user?->telephone) }}
                                    @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="prix text-xl">{{ fcfa($du) }}</span>
                                <button type="button" class="btn btn-mais btn-sm" @click="ouvert = ! ouvert" x-text="ouvert ? 'Fermer' : 'Reverser'">Reverser</button>
                            </div>
                        </div>
                        <form x-show="ouvert" x-cloak method="post" action="{{ route('direction.reversements.store') }}" class="mt-4 grid gap-3 border-t border-trait pt-4 sm:grid-cols-2 lg:grid-cols-4">
                            @csrf
                            <input type="hidden" name="marchand_id" value="{{ $marchand->id }}">
                            <div>
                                <label for="montant-{{ $marchand->id }}" class="etiquette text-sm">Montant (F)</label>
                                <input id="montant-{{ $marchand->id }}" name="montant" type="number" min="1" max="{{ $du }}" step="1" class="champ" value="{{ (int) old('marchand_id') === $marchand->id ? old('montant') : $du }}" required>
                            </div>
                            <div>
                                <label for="reseau-{{ $marchand->id }}" class="etiquette text-sm">Envoyé par</label>
                                <select id="reseau-{{ $marchand->id }}" name="reseau" class="champ">
                                    @foreach (Reversement::MOYENS as $cle => $libelle)
                                        <option value="{{ $cle }}" @selected(($marchand->reseau_paiement ?? 'mixx') === $cle)>{{ $libelle }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="telephone-{{ $marchand->id }}" class="etiquette text-sm">Numéro</label>
                                <input id="telephone-{{ $marchand->id }}" name="telephone" type="tel" class="champ" value="{{ tel($marchand->numero_paiement ?? $marchand->user?->telephone) }}">
                            </div>
                            <div>
                                <label for="reference-{{ $marchand->id }}" class="etiquette text-sm">Référence <span class="font-normal text-cendre">(facultatif)</span></label>
                                <input id="reference-{{ $marchand->id }}" name="reference" class="champ" maxlength="80" placeholder="N° de transaction">
                            </div>
                            @if ((int) old('marchand_id') === $marchand->id)
                                @foreach ($errors->all() as $message)<p class="erreur sm:col-span-2 lg:col-span-4">{{ $message }}</p>@endforeach
                            @endif
                            <div class="sm:col-span-2 lg:col-span-4">
                                <button class="btn btn-mais">Noter le reversement</button>
                            </div>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="mt-8" aria-labelledby="titre-historique">
        <h2 id="titre-historique" class="text-xl font-bold">Reversements faits</h2>
        @if ($reversements->isEmpty())
            <p class="surface mt-3 p-5 text-cendre">Aucun reversement pour l'instant.</p>
        @else
            <div class="surface mt-3 overflow-x-auto">
                <table class="tableau">
                    <thead><tr><th scope="col">Date</th><th scope="col">Marchand</th><th scope="col">Moyen</th><th scope="col" class="text-right">Montant</th><th scope="col">Par</th></tr></thead>
                    <tbody>
                        @foreach ($reversements as $r)
                            <tr>
                                <td class="whitespace-nowrap">{{ $r->effectue_le->translatedFormat('j M Y, H\hi') }}</td>
                                <td>{{ $r->marchand->nom_commercial }}</td>
                                <td>{{ $r->libelleMoyen() }}@if ($r->telephone)<span class="block text-sm text-cendre">{{ tel($r->telephone) }}{{ $r->reference ? ', réf. '.$r->reference : '' }}</span>@endif</td>
                                <td class="text-right tabular-nums">{{ fcfa($r->montant) }}</td>
                                <td>{{ $r->auteur?->nom_complet }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $reversements->links() }}</div>
        @endif
    </section>
</x-layouts.direction>
