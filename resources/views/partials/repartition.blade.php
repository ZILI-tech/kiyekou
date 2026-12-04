{{-- Répartition des marchands : liste classée avec une barre par ligne (une seule couleur, une seule mesure). --}}
@php($max = max(1, (int) collect($lignes)->max('nombre')))
<section class="surface p-4" aria-labelledby="rep-{{ \Illuminate\Support\Str::slug($titre) }}">
    <h2 id="rep-{{ \Illuminate\Support\Str::slug($titre) }}" class="font-semibold">{{ $titre }}</h2>
    <table class="mt-2 w-full text-[0.95rem]">
        <caption class="sr-only">{{ $titre }}, nombre de marchands actifs</caption>
        <tbody>
            @foreach ($lignes as $ligne)
                <tr>
                    <th scope="row" class="w-2/5 py-1.5 pr-3 text-left font-normal">{{ $ligne['nom'] }}</th>
                    <td class="py-1.5" aria-hidden="true">
                        <span class="block h-2.5 rounded-r-[4px] bg-teinture" style="width: {{ $ligne['nombre'] > 0 ? max(2, round($ligne['nombre'] / $max * 100)) : 0 }}%"></span>
                    </td>
                    <td class="w-12 py-1.5 pl-3 text-right font-semibold tabular-nums">{{ $ligne['nombre'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
