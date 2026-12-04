<x-layouts.terrain titre="Identifiants du marchand" actif="index">
    <div class="mx-auto max-w-md">
        <div class="ticket overflow-hidden" style="--fond-ticket: var(--color-fond)">
            <div class="p-5">
                <p class="text-sm font-semibold">Identifiants de connexion à remettre</p>
                <p class="mt-1 font-titre text-2xl font-bold">{{ $marchand->nom_commercial }}</p>
                @if ($marchand->user->nom_complet !== $marchand->nom_commercial)
                    <p>{{ $marchand->user->nom_complet }}</p>
                @endif
            </div>
            <div class="ticket-coupe"></div>
            <dl class="grid gap-3 p-5">
                <div>
                    <dt class="text-sm font-semibold">Téléphone</dt>
                    <dd class="font-titre text-3xl font-bold tracking-wide">{{ tel($marchand->user->telephone) }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-semibold">Code secret</dt>
                    <dd class="font-titre text-4xl font-extrabold tracking-[0.2em]">{{ $code }}</dd>
                </div>
            </dl>
        </div>

        <p class="mt-4">Recopiez ces identifiants sur papier pour le marchand. Ce code ne sera plus affiché : en cas d'oubli, la direction en créera un nouveau.</p>
        <p class="mt-2 text-sm text-cendre">Adresse à donner au marchand : <span class="font-semibold text-encre">{{ url('/connexion') }}</span></p>

        <div class="mt-5 grid gap-2">
            <a href="{{ route('agent.marchandises.index', $marchand) }}" class="btn btn-mais">Saisir ses marchandises</a>
            <a href="{{ route('agent.marchands.create') }}" class="btn btn-contour">Inscrire un autre marchand</a>
            <button type="button" class="btn btn-contour" onclick="window.print()">Imprimer</button>
        </div>
    </div>
</x-layouts.terrain>
