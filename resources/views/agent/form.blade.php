<x-layouts.terrain :titre="$marchand ? 'Corriger la fiche' : 'Inscrire un marchand'" :actif="$marchand ? 'index' : 'nouveau'" :retour="route('agent.index')">
    <x-slot:tete>@vite('resources/js/carte.js')</x-slot:tete>

    <h1 class="text-2xl font-bold lg:hidden">{{ $marchand ? 'Corriger la fiche' : 'Inscrire un marchand' }}</h1>
    @if ($marchand)
        <p class="mb-5 text-cendre">{{ $marchand->nom_commercial }}, {{ mb_strtolower($marchand->statut->libelle()) }}</p>
    @else
        <p class="mb-5 text-cendre">Remplissez la fiche devant le point de vente : la position GPS sera celle de votre téléphone. Le marchand est visible des clients dès l'enregistrement.</p>
    @endif

    @include('partials.fiche-marchand', [
        'mode' => 'agent',
        'action' => $marchand ? route('agent.marchands.update', $marchand) : route('agent.marchands.store'),
        'methode' => $marchand ? 'PUT' : 'POST',
        'libelleEnvoi' => $marchand ? 'Enregistrer les corrections' : 'Enregistrer le marchand',
    ])
</x-layouts.terrain>
