@props(['paginator'])

@if($paginator->hasPages())
<div class="pagination">

    @if($paginator->onFirstPage())
    <span class="disabled">Prev</span>
    @else
    <a href="{{ $paginator->previousPageUrl() }}" data-page="{{ $paginator->currentPage() - 1 }}">Prev</a>
    @endif

    @foreach($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
    @if($page == $paginator->currentPage())
    <span class="active">{{ $page }}</span>
    @else
    <a href="{{ $url }}" data-page="{{ $page }}">{{ $page }}</a>
    @endif
    @endforeach

    @if($paginator->hasMorePages())
    <a href="{{ $paginator->nextPageUrl() }}" data-page="{{ $paginator->currentPage() + 1 }}">Next</a>
    @else
    <span class="disabled">Next</span>
    @endif

</div>
@endif