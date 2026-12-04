@if ($paginator->hasPages())
    <nav class="mt-5 flex items-center justify-between gap-3" aria-label="{{ __('Pages') }}">
        @if ($paginator->onFirstPage())
            <span class="btn btn-contour btn-sm opacity-40" aria-disabled="true"><x-icone nom="fleche-gauche" :taille="18" /> {{ __('Précédente') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-contour btn-sm"><x-icone nom="fleche-gauche" :taille="18" /> {{ __('Précédente') }}</a>
        @endif
        <span class="text-sm text-cendre">{{ __('Page :page sur :total', ['page' => $paginator->currentPage(), 'total' => $paginator->lastPage()]) }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-contour btn-sm">{{ __('Suivante') }} <x-icone nom="fleche-droite" :taille="18" /></a>
        @else
            <span class="btn btn-contour btn-sm opacity-40" aria-disabled="true">{{ __('Suivante') }} <x-icone nom="fleche-droite" :taille="18" /></span>
        @endif
    </nav>
@endif
