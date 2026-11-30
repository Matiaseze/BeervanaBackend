@if($paginator->hasPages())
<nav class="beer-pagination my-3" aria-label="Páginas de cervezas">
    <div class="beer-pagination-mobile">
        @if($paginator->onFirstPage())
            <span class="page-link disabled" aria-disabled="true">Anterior</span>
        @else
            <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Anterior</a>
        @endif
        <span class="beer-pagination-current" aria-current="page" aria-label="Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if($paginator->hasMorePages())
            <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente</a>
        @else
            <span class="page-link disabled" aria-disabled="true">Siguiente</span>
        @endif
    </div>
    <ul class="pagination beer-pagination-desktop justify-content-center">
        <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
            @if($paginator->onFirstPage())<span class="page-link" aria-disabled="true">Anterior</span>
            @else<a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Anterior</a>@endif
        </li>
        @foreach($elements as $element)
            @if(is_string($element))
                <li class="page-item disabled"><span class="page-link">{{ $element }}</span></li>
            @else
                @foreach($element as $page => $url)
                    <li class="page-item {{ $page == $paginator->currentPage() ? 'active' : '' }}">
                        @if($page == $paginator->currentPage())<span class="page-link" aria-current="page">{{ $page }}</span>
                        @else<a class="page-link" href="{{ $url }}" aria-label="Página {{ $page }}">{{ $page }}</a>@endif
                    </li>
                @endforeach
            @endif
        @endforeach
        <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">
            @if($paginator->hasMorePages())<a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente</a>
            @else<span class="page-link" aria-disabled="true">Siguiente</span>@endif
        </li>
    </ul>
</nav>
@endif
