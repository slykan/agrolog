@php
    $jaStvarni = request()->attributes->get('savjetnik') ?? Auth::user();
    $uKlijentu = request()->attributes->has('savjetnik');
    $brojKlijenata = \App\Models\Pristup::aktivni()->where('savjetnik_id', $jaStvarni->id)->count();
    $imaPreporuke = ! $uKlijentu && \App\Models\Preporuka::where('vlasnik_id', $jaStvarni->id)->exists();
@endphp
<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-[72px]">
            <div class="flex flex-1 min-w-0">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <x-application-logo class="block h-10" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden xl:flex items-center gap-3 2xl:gap-4 whitespace-nowrap xl:ms-auto">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        Početna
                    </x-nav-link>
                    <x-nav-link :href="route('parcele')" :active="request()->routeIs('parcele')">
                        Parcele &amp; Kulture
                    </x-nav-link>
                    {{-- Aktivnosti: podizbornik s gnojidbom i prskanjem --}}
                    <div class="relative inline-flex" x-data="{ akt: false }" @click.outside="akt = false" @keydown.escape.window="akt = false">
                        <button type="button" @click="akt = ! akt" :aria-expanded="akt"
                                class="inline-flex items-center gap-1 text-sm font-medium focus:outline-none transition {{ request()->routeIs('kalendar', 'savjetodavna', 'gnojidba', 'prskanje', 'berba', 'radovi', 'eko-sheme', 'plavi-dizel', 'potpore') ? 'text-green-700' : 'text-gray-600 hover:text-green-700' }}">
                            Aktivnosti
                            <svg class="h-4 w-4 transition" :class="akt && 'rotate-180'" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                        </button>
                        <div x-show="akt" x-cloak x-transition.origin.top.left
                             class="absolute left-0 top-full z-50 mt-1 w-48 rounded-md bg-white py-1 shadow-lg ring-1 ring-black/5">
                            <a href="{{ route('kalendar') }}" class="block px-4 py-2 text-sm {{ request()->routeIs('kalendar') ? 'bg-green-50 text-green-800 font-medium' : 'text-gray-700 hover:bg-gray-100' }}">Kalendar</a>
                            <a href="{{ route('savjetodavna') }}" class="block px-4 py-2 text-sm {{ request()->routeIs('savjetodavna') ? 'bg-green-50 text-green-800 font-medium' : 'text-gray-700 hover:bg-gray-100' }}">Preporuke Savjetodavne</a>
                            <a href="{{ route('radovi', ['vrsta' => 'sjetva']) }}" class="block px-4 py-2 text-sm {{ request()->routeIs('radovi') && request('vrsta') === 'sjetva' ? 'bg-green-50 text-green-800 font-medium' : 'text-gray-700 hover:bg-gray-100' }}">Sjetva</a>
                            <a href="{{ route('gnojidba') }}" class="block px-4 py-2 text-sm {{ request()->routeIs('gnojidba') ? 'bg-green-50 text-green-800 font-medium' : 'text-gray-700 hover:bg-gray-100' }}">Gnojidba</a>
                            <a href="{{ route('prskanje') }}" class="block px-4 py-2 text-sm {{ request()->routeIs('prskanje') ? 'bg-green-50 text-green-800 font-medium' : 'text-gray-700 hover:bg-gray-100' }}">Prskanje</a>
                            <a href="{{ route('berba') }}" class="block px-4 py-2 text-sm {{ request()->routeIs('berba') ? 'bg-green-50 text-green-800 font-medium' : 'text-gray-700 hover:bg-gray-100' }}">Berba i žetva</a>
                            <a href="{{ route('radovi') }}" class="block px-4 py-2 text-sm {{ request()->routeIs('radovi') && request('vrsta') !== 'sjetva' ? 'bg-green-50 text-green-800 font-medium' : 'text-gray-700 hover:bg-gray-100' }}">Ostali radovi</a>
                            <a href="{{ route('eko-sheme') }}" class="block px-4 py-2 text-sm {{ request()->routeIs('eko-sheme') ? 'bg-green-50 text-green-800 font-medium' : 'text-gray-700 hover:bg-gray-100' }}">Eko sheme</a>
                            <a href="{{ route('plavi-dizel') }}" class="block px-4 py-2 text-sm {{ request()->routeIs('plavi-dizel') ? 'bg-green-50 text-green-800 font-medium' : 'text-gray-700 hover:bg-gray-100' }}">Plavi dizel</a>
                            <a href="{{ route('potpore') }}" class="block px-4 py-2 text-sm {{ request()->routeIs('potpore') ? 'bg-green-50 text-green-800 font-medium' : 'text-gray-700 hover:bg-gray-100' }}">Procjena potpora</a>
                        </div>
                    </div>
                    <x-nav-link :href="route('skladiste')" :active="request()->routeIs('skladiste')">
                        Skladište
                    </x-nav-link>
                    <x-nav-link :href="route('mehanizacija')" :active="request()->routeIs('mehanizacija')">
                        Mehanizacija
                    </x-nav-link>
                    <x-nav-link :href="route('troskovi')" :active="request()->routeIs('troskovi')">
                        Troškovi
                    </x-nav-link>
                    {{-- Tržnica: svi oglasi (javno) i moji proizvodi --}}
                    <div class="relative inline-flex" x-data="{ trz: false }" @click.outside="trz = false" @keydown.escape.window="trz = false">
                        <button type="button" @click="trz = ! trz" :aria-expanded="trz"
                                class="inline-flex items-center gap-1 text-sm font-medium focus:outline-none transition {{ request()->routeIs('trznica*') ? 'text-green-700' : 'text-gray-600 hover:text-green-700' }}">
                            Tržnica
                            <svg class="h-4 w-4 transition" :class="trz && 'rotate-180'" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                        </button>
                        <div x-show="trz" x-cloak x-transition.origin.top.left
                             class="absolute left-0 top-full z-50 mt-1 w-52 rounded-md bg-white py-1 shadow-lg ring-1 ring-black/5">
                            <a href="{{ route('trznica') }}" class="block px-4 py-2 text-sm {{ request()->routeIs('trznica') ? 'bg-green-50 text-green-800 font-medium' : 'text-gray-700 hover:bg-gray-100' }}">Svi oglasi</a>
                            <a href="{{ route('trznica.moji') }}" class="block px-4 py-2 text-sm {{ request()->routeIs('trznica.moji*') ? 'bg-green-50 text-green-800 font-medium' : 'text-gray-700 hover:bg-gray-100' }}">Moji proizvodi</a>
                            <a href="{{ route('gospodarstva') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Gospodarstva</a>
                        </div>
                    </div>
                    <x-nav-link :href="route('docs')" :active="request()->routeIs('docs')">
                        Upute
                    </x-nav-link>
                </div>
            </div>

            @include('partials.zvono')

            <!-- Settings Dropdown -->
            <div class="hidden xl:flex xl:items-center xl:ms-2">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center ps-2 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-600 bg-white hover:text-green-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ $jaStvarni->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        @unless($uKlijentu)
                        <x-dropdown-link :href="route('profile.edit')">
                            Profil
                        </x-dropdown-link>
                        <x-dropdown-link :href="route('recenzija')">
                            🌱 Napiši recenziju
                        </x-dropdown-link>
                        @endunless
                        <x-dropdown-link :href="route('izvjestaji')">
                            Izvještaji
                        </x-dropdown-link>
                        <x-dropdown-link :href="route('potpore')">
                            💶 Procjena potpora
                        </x-dropdown-link>
                        <x-dropdown-link :href="route('plavi-dizel')">
                            ⛽ Plavi dizel
                        </x-dropdown-link>
                        @if($brojKlijenata || $jaStvarni->je_savjetnik)
                        <x-dropdown-link :href="route('klijenti')">
                            Klijenti ({{ $brojKlijenata }})
                        </x-dropdown-link>
                        @endif
                        @if($imaPreporuke)
                        <x-dropdown-link :href="route('preporuke.index')">
                            Preporuke savjetnika
                        </x-dropdown-link>
                        @endif
                        <x-dropdown-link :href="route('docs')">
                            Upute
                        </x-dropdown-link>
                        <x-dropdown-link :href="route('izvori')">
                            Izvori podataka
                        </x-dropdown-link>

                        @can('admin')
                            <x-dropdown-link :href="route('admin.korisnici')">
                                Admin
                            </x-dropdown-link>
                            <x-dropdown-link :href="route('admin.aktivnosti')">
                                Dnevnik aktivnosti
                            </x-dropdown-link>
                            <x-dropdown-link :href="route('admin.obavijesti')">
                                Obavijesti korisnicima
                            </x-dropdown-link>
                            <x-dropdown-link :href="route('admin.recenzije')">
                                Recenzije{{ ($naPreg = \App\Models\Recenzija::whereNull('odobreno_at')->whereNull('skriveno_at')->count()) ? ' (' . $naPreg . ' čeka)' : '' }}
                            </x-dropdown-link>
                            <x-dropdown-link :href="route('admin.prijave')">
                                Prijave sadržaja{{ ($novePrijave = \App\Models\PrijavaSadrzaja::where('status', 'nova')->count()) ? ' (' . $novePrijave . ')' : '' }}
                            </x-dropdown-link>
                            <x-dropdown-link :href="route('admin.gospodarstva')">
                                Gospodarstva{{ ($naPregledu = \App\Models\Prezentacija::where('vidljivo', true)->whereNull('odobreno_at')->whereNull('odbijeno_razlog')->count()) ? ' (' . $naPregledu . ' čeka)' : '' }}
                            </x-dropdown-link>
                        @endcan

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').requestSubmit();">
                                Odjava
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 ms-1 flex items-center xl:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden xl:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">Početna</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('parcele')" :active="request()->routeIs('parcele')">Parcele &amp; Kulture</x-responsive-nav-link>
            <div class="ps-4 pt-2 pb-1 text-xs font-semibold uppercase tracking-wide text-gray-400">Aktivnosti</div>
            <x-responsive-nav-link :href="route('kalendar')" :active="request()->routeIs('kalendar')" class="ps-7">Kalendar</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('savjetodavna')" :active="request()->routeIs('savjetodavna')" class="ps-7">Preporuke Savjetodavne</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('radovi', ['vrsta' => 'sjetva'])" :active="request()->routeIs('radovi') && request('vrsta') === 'sjetva'" class="ps-7">Sjetva</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('gnojidba')" :active="request()->routeIs('gnojidba')" class="ps-7">Gnojidba</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('prskanje')" :active="request()->routeIs('prskanje')" class="ps-7">Prskanje</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('berba')" :active="request()->routeIs('berba')" class="ps-7">Berba i žetva</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('radovi')" :active="request()->routeIs('radovi') && request('vrsta') !== 'sjetva'" class="ps-7">Ostali radovi</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('eko-sheme')" :active="request()->routeIs('eko-sheme')" class="ps-7">Eko sheme</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('plavi-dizel')" :active="request()->routeIs('plavi-dizel')" class="ps-7">Plavi dizel</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('potpore')" :active="request()->routeIs('potpore')" class="ps-7">Procjena potpora</x-responsive-nav-link>
            <div class="border-t border-gray-100 my-1"></div>
            <x-responsive-nav-link :href="route('skladiste')" :active="request()->routeIs('skladiste')">Skladište</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('mehanizacija')" :active="request()->routeIs('mehanizacija')">Mehanizacija</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('troskovi')" :active="request()->routeIs('troskovi')">Troškovi</x-responsive-nav-link>
            <div class="ps-4 pt-2 pb-1 text-xs font-semibold uppercase tracking-wide text-gray-400">Tržnica</div>
            <x-responsive-nav-link :href="route('trznica')" :active="request()->routeIs('trznica')" class="ps-7">Svi oglasi</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('trznica.moji')" :active="request()->routeIs('trznica.moji*')" class="ps-7">Moji proizvodi</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('gospodarstva')" class="ps-7">Gospodarstva</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('docs')" :active="request()->routeIs('docs')">Upute</x-responsive-nav-link>
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ $jaStvarni->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ $jaStvarni->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                @unless($uKlijentu)
                <x-responsive-nav-link :href="route('profile.edit')">
                    Profil
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('recenzija')" :active="request()->routeIs('recenzija')">
                    🌱 Napiši recenziju
                </x-responsive-nav-link>
                @endunless
                <x-responsive-nav-link :href="route('izvjestaji')" :active="request()->routeIs('izvjestaji*')">
                    Izvještaji
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('potpore')" :active="request()->routeIs('potpore')">
                    💶 Procjena potpora
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('plavi-dizel')" :active="request()->routeIs('plavi-dizel')">
                    ⛽ Plavi dizel
                </x-responsive-nav-link>
                @if($brojKlijenata || $jaStvarni->je_savjetnik)
                <x-responsive-nav-link :href="route('klijenti')">
                    Klijenti ({{ $brojKlijenata }})
                </x-responsive-nav-link>
                @endif
                @if($imaPreporuke)
                <x-responsive-nav-link :href="route('preporuke.index')">
                    Preporuke savjetnika
                </x-responsive-nav-link>
                @endif
                <x-responsive-nav-link :href="route('docs')">
                    Upute
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('izvori')">
                    Izvori podataka
                </x-responsive-nav-link>

                @can('admin')
                    <x-responsive-nav-link :href="route('admin.korisnici')" :active="request()->routeIs('admin.korisni*')">
                        Admin
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.aktivnosti')" :active="request()->routeIs('admin.aktivnosti')">
                        Dnevnik aktivnosti
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.obavijesti')" :active="request()->routeIs('admin.obavijesti*')">
                        Obavijesti korisnicima
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.recenzije')" :active="request()->routeIs('admin.recenzije*')">
                        Recenzije
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.prijave')" :active="request()->routeIs('admin.prijave*')">
                        Prijave sadržaja
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.gospodarstva')" :active="request()->routeIs('admin.gospodarstva*')">
                        Gospodarstva na popisu
                    </x-responsive-nav-link>
                @endcan

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').requestSubmit();">
                        Odjava
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
