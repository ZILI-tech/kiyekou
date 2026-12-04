<x-layouts.terrain titre="Mes inscriptions" actif="index">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold lg:hidden">Mes inscriptions</h1>
        <a href="{{ route('agent.marchands.create') }}" class="btn btn-mais"><x-icone nom="plus" /> Inscrire un marchand</a>
        <form method="get" class="flex w-full gap-2 sm:w-auto">
            <label for="q-agent" class="sr-only">Chercher un marchand</label>
            <input id="q-agent" name="q" value="{{ request('q') }}" class="champ" placeholder="Nom de la boutique">
            <button class="btn btn-contour" aria-label="Chercher"><x-icone nom="chercher" /></button>
        </form>
    </div>

    @if ($marchands->isEmpty())
        <p class="mt-5 rounded-2xl bg-white p-5">Aucune inscription pour l'instant. Rendez-vous devant un point de vente et touchez « Inscrire un marchand ».</p>
    @else
        <ul class="mt-5 grid gap-2">
            @foreach ($marchands as $marchand)
                <li class="surface p-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold">{{ $marchand->nom_commercial }}</p>
                            <p class="text-sm text-cendre">{{ $marchand->user->nom_complet }}, {{ tel($marchand->user->telephone) }}</p>
                            <p class="text-sm text-cendre">{{ $marchand->emplacement() }}</p>
                        </div>
                        <span class="badge {{ $marchand->statut->ton() }}">{{ $marchand->statut->libelle() }}</span>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <a href="{{ route('agent.marchands.edit', $marchand) }}" class="btn btn-contour btn-sm"><x-icone nom="modifier" :taille="18" /> Corriger la fiche</a>
                        <a href="{{ route('agent.marchandises.index', $marchand) }}" class="btn btn-contour btn-sm"><x-icone nom="marchandises" :taille="18" /> Marchandises ({{ $marchand->marchandises_count }})</a>
                    </div>
                </li>
            @endforeach
        </ul>
        {{ $marchands->links('partials.pagination') }}
    @endif
</x-layouts.terrain>
