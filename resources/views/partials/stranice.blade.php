{{-- Stranice (paginacija) na hrvatskom: ‹ 1 2 3 › --}}
@if ($p->hasPages())
    <nav class="flex items-center justify-center gap-1.5" aria-label="Stranice">
        @php $gumb = 'min-w-10 h-10 px-3 inline-flex items-center justify-center rounded-xl text-sm font-semibold transition'; @endphp
        @if ($p->onFirstPage())
            <span class="{{ $gumb }} text-gray-300" aria-hidden="true">‹</span>
        @else
            <a href="{{ $p->previousPageUrl() }}" rel="prev" class="{{ $gumb }} text-gray-700 ring-1 ring-gray-200 hover:ring-green-400" aria-label="Prethodna stranica">‹</a>
        @endif
        @foreach (range(1, $p->lastPage()) as $s)
            @if ($s === $p->currentPage())
                <span class="{{ $gumb }} bg-[#022a20] text-white" aria-current="page">{{ $s }}</span>
            @else
                <a href="{{ $p->url($s) }}" class="{{ $gumb }} text-gray-700 ring-1 ring-gray-200 hover:ring-green-400" aria-label="Stranica {{ $s }}">{{ $s }}</a>
            @endif
        @endforeach
        @if ($p->hasMorePages())
            <a href="{{ $p->nextPageUrl() }}" rel="next" class="{{ $gumb }} text-gray-700 ring-1 ring-gray-200 hover:ring-green-400" aria-label="Sljedeća stranica">›</a>
        @else
            <span class="{{ $gumb }} text-gray-300" aria-hidden="true">›</span>
        @endif
    </nav>
@endif
