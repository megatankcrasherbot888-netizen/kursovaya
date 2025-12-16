@if ($paginator->hasPages())
    <nav class="pagination">
        <ul class="pagination-list">

            @if ($paginator->onFirstPage())
                <li class="disabled">«</li>
            @else
                <li>
                    <a href="{{ $paginator->previousPageUrl() }}">«</a>
                </li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="dots">{{ $element }}</li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="active">{{ $page }}</li>
                        @else
                            <li>
                                <a href="{{ $url }}">{{ $page }}</a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li>
                    <a href="{{ $paginator->nextPageUrl() }}">»</a>
                </li>
            @else
                <li class="disabled">»</li>
            @endif

        </ul>
    </nav>
@endif
