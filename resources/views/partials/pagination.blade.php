@if ($paginator->hasPages())
    <nav class="mt-5 flex items-center justify-between gap-3" aria-label="Pages">
        @if ($paginator->onFirstPage())
            <span class="btn btn-contour btn-sm opacity-40" aria-disabled="true"><x-icone nom="fleche-gauche" :taille="18" /> Précédente</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-contour btn-sm"><x-icone nom="fleche-gauche" :taille="18" /> Précédente</a>
        @endif
        <span class="text-sm text-cendre">Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-contour btn-sm">Suivante <x-icone nom="fleche-droite" :taille="18" /></a>
        @else
            <span class="btn btn-contour btn-sm opacity-40" aria-disabled="true">Suivante <x-icone nom="fleche-droite" :taille="18" /></span>
        @endif
    </nav>
@endif
