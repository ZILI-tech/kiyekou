@php
    $user = auth()->user();
    $gabarit = match (true) {
        $user->estMarchand() => 'layouts.marchand',
        $user->estDirection() => 'layouts.direction',
        $user->estAgent() => 'layouts.agent',
        default => 'layouts.public',
    };
@endphp
<x-dynamic-component :component="$gabarit" :titre="__('Notifications')">
    <h1 class="mb-4 text-2xl font-bold lg:hidden">{{ __('Notifications') }}</h1>
    @if ($notifications->isEmpty())
        <p class="rounded-2xl bg-voile p-5">{{ __('Aucune notification pour l\'instant. Les nouvelles commandes et les décisions de la direction s\'afficheront ici.') }}</p>
    @else
        <ul class="surface divide-y divide-trait">
            @foreach ($notifications as $notification)
                <li>
                    <a href="{{ $notification->data['lien'] ?? '#' }}" class="flex gap-3 px-4 py-3 hover:bg-voile">
                        <span @class(['mt-2 h-2.5 w-2.5 flex-none rounded-full', 'bg-mais' => $notification->read_at === null, 'bg-transparent' => $notification->read_at !== null])></span>
                        <span class="min-w-0 flex-1">
                            <span @class(['block', 'font-semibold' => $notification->read_at === null])>{{ \App\Support\TexteNotification::affiche($notification->data) }}</span>
                            <span class="text-sm text-cendre">{{ $notification->created_at->diffForHumans() }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        {{ $notifications->links('partials.pagination') }}
    @endif
</x-dynamic-component>
