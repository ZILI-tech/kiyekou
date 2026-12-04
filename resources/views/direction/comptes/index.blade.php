<x-layouts.direction titre="Comptes et agents" actif="comptes">
    @if (session('identifiants'))
        @php($id = session('identifiants'))
        <div class="ticket mb-5 max-w-md overflow-hidden" style="--fond-ticket: var(--color-fond)" role="status">
            <div class="p-5">
                <p class="text-sm font-semibold">Identifiants à remettre, affichés une seule fois</p>
                <p class="font-titre text-xl font-bold">{{ $id['nom'] }}</p>
            </div>
            <div class="ticket-coupe"></div>
            <dl class="grid grid-cols-2 gap-3 p-5">
                <div><dt class="text-sm font-semibold">Téléphone</dt><dd class="font-titre text-2xl font-bold">{{ $id['telephone'] }}</dd></div>
                <div><dt class="text-sm font-semibold">Code secret</dt><dd class="font-titre text-2xl font-extrabold tracking-[0.15em]">{{ $id['code'] }}</dd></div>
            </dl>
        </div>
    @endif

    <div class="flex flex-wrap items-end gap-3">
        <form method="get" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="c-role" class="etiquette">Rôle</label>
                <select id="c-role" name="role" class="champ">
                    <option value="">Tous</option>
                    @foreach (\App\Enums\Role::cases() as $r)<option value="{{ $r->value }}" @selected($role === $r)>{{ $r->libelle() }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="c-q" class="etiquette">Nom ou téléphone</label>
                <input id="c-q" name="q" value="{{ request('q') }}" class="champ">
            </div>
            <button class="btn btn-primaire">Filtrer</button>
        </form>
        <a href="{{ route('direction.comptes.create') }}" class="btn btn-mais ml-auto"><x-icone nom="plus" :taille="18" /> Nouvel agent ou membre de la direction</a>
    </div>

    <div class="surface mt-4 overflow-x-auto">
        <table class="tableau">
            <thead><tr><th scope="col">Nom</th><th scope="col">Téléphone</th><th scope="col">Rôle</th><th scope="col">État</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
                @foreach ($comptes as $compte)
                    <tr @class(['opacity-60' => ! $compte->actif])>
                        <td>
                            {{ $compte->nom_complet }}
                            @if ($compte->marchand)<a href="{{ route('direction.marchands.show', $compte->marchand) }}" class="block text-sm text-teinture underline">{{ $compte->marchand->nom_commercial }}</a>@endif
                        </td>
                        <td class="whitespace-nowrap">{{ tel($compte->telephone) }}</td>
                        <td>{{ $compte->role->libelle() }}</td>
                        <td><span class="badge {{ $compte->actif ? 'badge-feuille' : 'badge-cendre' }}">{{ $compte->actif ? 'Actif' : 'Désactivé' }}</span></td>
                        <td class="whitespace-nowrap text-right">
                            <form method="post" action="{{ route('direction.comptes.reinitialiser', $compte) }}" class="inline" data-confirmer="Créer un nouveau code secret pour {{ $compte->nom_complet }} ?">
                                @csrf
                                <button class="text-sm font-semibold text-teinture underline underline-offset-2">Nouveau code</button>
                            </form>
                            @unless ($compte->is(auth()->user()))
                                <form method="post" action="{{ route('direction.comptes.basculer', $compte) }}" class="ml-3 inline">
                                    @csrf
                                    <button class="text-sm font-semibold {{ $compte->actif ? 'text-piment' : 'text-feuille' }} underline underline-offset-2">{{ $compte->actif ? 'Désactiver' : 'Réactiver' }}</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $comptes->links('partials.pagination') }}
</x-layouts.direction>
