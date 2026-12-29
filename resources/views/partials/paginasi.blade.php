{{-- Tombol pembagian halaman: Sebelumnya, nomor halaman, Berikutnya. --}}
@if ($paginator->hasPages())
    <nav aria-label="Pembagian halaman">
        <ul class="paginasi">
            @if ($paginator->onFirstPage())
                <li class="mati"><span aria-disabled="true">Sebelumnya</span></li>
            @else
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="mati"><span>{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="aktif"><span aria-current="page">{{ $page }}</span></li>
                        @else
                            <li><a href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a></li>
            @else
                <li class="mati"><span aria-disabled="true">Berikutnya</span></li>
            @endif
        </ul>
    </nav>
@endif
