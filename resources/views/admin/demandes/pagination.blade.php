@if ($paginator->hasPages())
    <nav aria-label="Pagination des demandes">
        <p>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} sur {{ $paginator->total() }} demandes</p>
        <ul class="pagination">
            @if ($paginator->onFirstPage())
                <li class="page-item disabled"><span class="page-link" aria-disabled="true">Précédent</span></li>
            @else
                <li class="page-item"><a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Précédent</a></li>
            @endif
            <li class="page-item active" aria-current="page"><span class="page-link">{{ $paginator->currentPage() }}</span></li>
            @if ($paginator->hasMorePages())
                <li class="page-item"><a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant</a></li>
            @else
                <li class="page-item disabled"><span class="page-link" aria-disabled="true">Suivant</span></li>
            @endif
        </ul>
    </nav>
@endif
