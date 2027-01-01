@include('partials.cookie-consent')

@php
    $stupci = [
        'Evidencija' => [
            [route('evidencija.prskanje'), 'Evidencija prskanja'],
            [route('evidencija.gnojidba'), 'Evidencija gnojidbe'],
            [route('alati'), 'Alati i kalkulatori'],
        ],
        'Zajednica' => [
            [route('trznica'), 'Tržnica'],
            [route('gospodarstva'), 'Gospodarstva'],
            [route('novosti'), 'Novosti'],
            [route('vodici'), 'Vodiči'],
        ],
        'Pomoć' => [
            [route('docs'), 'Upute'],
            [route('about'), 'O nama'],
            [route('contact'), 'Kontakt'],
            [route('oglasavanje'), 'Oglašavanje'],
        ],
    ];
@endphp

<footer class="bg-gray-900 text-gray-400 mt-8 text-sm">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 pt-10 sm:pt-12 pb-8">
        {{-- mobitel: marka preko cijele širine, ispod tri stupca poveznica jedan do drugog --}}
        <div class="grid grid-cols-3 gap-x-3 gap-y-8 sm:grid-cols-2 sm:gap-10 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
            {{-- marka --}}
            <div class="col-span-3 sm:col-span-1 text-center sm:text-left">
                <a href="{{ url('/') }}" aria-label="agro-log.app — naslovnica" class="inline-block"><x-application-logo bijeli class="h-9" /></a>
                <p class="mt-4 max-w-xs mx-auto sm:mx-0 leading-relaxed text-gray-400">
                    Evidencija prskanja i gnojidbe za hrvatske poljoprivrednike, s ARKOD kartom i pripremom za AGRONET.
                </p>
                @guest
                    <div class="mt-5 flex flex-wrap justify-center sm:justify-start gap-3">
                        <a href="{{ route('register') }}" class="inline-flex items-center rounded-lg bg-[#86bc25] px-4 py-2 font-semibold text-[#022a20] hover:bg-[#9bd131] transition">Registracija</a>
                        <a href="{{ route('login') }}" class="inline-flex items-center rounded-lg px-4 py-2 font-semibold text-white ring-1 ring-white/20 hover:bg-white/10 transition">Prijava</a>
                    </div>
                @endguest
            </div>

            {{-- stupci poveznica --}}
            @foreach ($stupci as $naslov => $poveznice)
                <nav aria-label="{{ $naslov }}" class="text-center sm:text-left">
                    <h3 class="text-[11px] sm:text-xs font-bold uppercase tracking-[0.12em] sm:tracking-[0.2em] text-white">{{ $naslov }}</h3>
                    <ul class="mt-3 sm:mt-4 space-y-2 sm:space-y-2.5 text-[13px] sm:text-sm leading-snug">
                        @foreach ($poveznice as [$href, $tekst])
                            <li><a href="{{ $href }}" class="hover:text-white transition">{{ $tekst }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endforeach
        </div>

        {{-- donja traka --}}
        <div class="mt-10 pt-6 border-t border-white/10 flex flex-col gap-4">
            <div class="flex flex-col lg:flex-row items-center justify-between gap-3">
                <div class="flex flex-wrap justify-center gap-x-5 gap-y-2 text-xs">
                    <a href="{{ route('uvjeti') }}" class="hover:text-white transition">Uvjeti korištenja</a>
                    <a href="{{ route('privacy') }}" class="hover:text-white transition">Pravila privatnosti</a>
                    <a href="{{ route('kolacici') }}" class="hover:text-white transition">Pravila o kolačićima</a>
                    <a href="{{ route('brisanje') }}" class="hover:text-white transition">Brisanje računa</a>
                    <a href="{{ route('izvori') }}" class="hover:text-white transition">Izvori podataka</a>
                    <button type="button" onclick="window.dispatchEvent(new CustomEvent('agro-kolacici'))" class="hover:text-white transition">Postavke kolačića</button>
                </div>
                <span class="text-xs text-gray-500 text-center">© {{ date('Y') }} AgroLog. Sva prava pridržana. Izradio <a href="https://on-click.hr" target="_blank" class="hover:text-white transition">@on-click.hr</a></span>
            </div>
            @include('partials.napomena', ['klasa' => 'text-center lg:text-left text-xs text-gray-500'])
        </div>
    </div>
</footer>
