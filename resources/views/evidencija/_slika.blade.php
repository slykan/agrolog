{{-- Snimka zaslona za landing stranice evidencije: prikazuje se tek kad datoteka postoji u public/images/evidencija/ (webp ili jpg). --}}
@php
    $putanja = collect(['webp', 'jpg', 'png'])->map(fn ($e) => 'images/evidencija/'.$ime.'.'.$e)->first(fn ($p) => is_file(public_path($p)));
@endphp
@if ($putanja)
    <figure class="my-8">
        <img src="{{ asset($putanja) }}?v={{ filemtime(public_path($putanja)) }}" alt="{{ $alt }}" loading="lazy" decoding="async"
             data-zoom tabindex="0" title="Kliknite za povećanje"
             class="w-full h-auto rounded-2xl ring-1 ring-black/10 shadow-lg cursor-zoom-in">
        <p class="mt-2 text-xs text-gray-400 text-center">🔍 Kliknite sliku za povećanje</p>
        @isset($opis)
            <figcaption class="mt-3 text-sm text-gray-500 text-center">{{ $opis }}</figcaption>
        @endisset
    </figure>
@endif
