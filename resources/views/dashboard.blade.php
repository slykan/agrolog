<x-app-layout>
    <div class="py-3 sm:py-5 lg:py-6">
        <div class="max-w-5xl mx-auto px-3 sm:px-6 lg:px-8 space-y-4 sm:space-y-6">

            @unless(auth()->user()->parcele()->aktivne()->exists())
                <p class="text-sm text-gray-600">Dobrodošli, <span class="font-semibold text-gray-800">{{ auth()->user()->naziv_gospodarstva ?: auth()->user()->name }}</span></p>
            @endunless

            {{-- Savjetnik bez klijenata: jasan put do poziva --}}
            @if(auth()->user()->je_savjetnik && ! request()->attributes->has('savjetnik') && ! \App\Models\Pristup::aktivni()->where('savjetnik_id', auth()->id())->exists())
                <div class="rounded-xl border border-green-200 bg-green-50 p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-green-900"><strong>Još nemate klijenata.</strong> Pozovite svoje poljoprivrednike mailom, a oni sami odlučuju o pristupu.</p>
                    <a href="{{ route('klijenti') }}" class="btn-primary whitespace-nowrap text-center">Pozovi poljoprivrednike</a>
                </div>
            @endif

            {{-- Kvačica s registracije "želim predstaviti gospodarstvo", a prezentacija još nije poslana --}}
            @if(auth()->user()->zeli_prezentaciju && ! request()->attributes->has('savjetnik') && ! auth()->user()->prezentacija()->where('vidljivo', true)->exists())
                <div class="rounded-xl border border-green-200 bg-green-50 p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-green-900"><strong>Dovršite predstavljanje gospodarstva.</strong> Kupci vas tada pronađu na popisu Gospodarstva, a proizvode možete staviti na Tržnicu.</p>
                    <div class="flex items-center gap-3 shrink-0">
                        <a href="{{ route('profile.edit') }}#prezentacija" class="btn-primary whitespace-nowrap text-center">Predstavi gospodarstvo</a>
                        <form method="post" action="{{ route('profile.prezentacija.odustani') }}">@csrf<button class="text-sm text-gray-600 underline whitespace-nowrap">Ne želim</button></form>
                    </div>
                </div>
            @endif

            {{-- Zamolba za recenziju: nakon 2 tjedna korištenja i nekoliko zapisa, „Kasnije” pita opet za 30 dana --}}
            @if(\App\Models\Recenzija::zamoliti(auth()->user()))
                <div class="rounded-xl border border-green-200 bg-white p-4 sm:p-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between shadow-sm">
                    <div>
                        <p class="text-sm font-semibold text-gray-900"><span aria-hidden="true">🌱🌱🌱🌱🌱</span> Kako vam se sviđa AgroLog?</p>
                        <p class="text-sm text-gray-600 mt-0.5">Puno bi nam značilo da napišete par rečenica. Recenziju objavljujemo na naslovnoj stranici s nazivom vašeg gospodarstva, a drugim poljoprivrednicima pomaže da se odluče.</p>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <a href="{{ route('recenzija') }}" class="btn-primary whitespace-nowrap text-center">Napiši recenziju</a>
                        <form method="post" action="{{ route('recenzija.kasnije') }}">@csrf<button class="text-sm text-gray-600 underline whitespace-nowrap">Kasnije</button></form>
                    </div>
                </div>
            @endif

            {{-- Što je novo: najnovija novost, može se zatvoriti (pamti se u pregledniku po novosti) --}}
            @php
                $novost = \App\Http\Controllers\SadrzajController::novosti()[0] ?? null;
            @endphp
            @if($novost)
                <div x-data="{
                        kljuc: 'agrolog-novost-{{ $novost['slug'] }}',
                        vidljivo: false,
                        init() { try { this.vidljivo = localStorage.getItem(this.kljuc) !== 'zatvoreno' } catch (e) { this.vidljivo = true } },
                        zatvori() { this.vidljivo = false; try { localStorage.setItem(this.kljuc, 'zatvoreno') } catch (e) {} },
                     }"
                     x-show="vidljivo" x-cloak
                     class="relative bg-green-600 text-white rounded-xl p-6 pr-12 shadow-sm">
                    <button type="button" @click="zatvori()"
                            class="absolute top-3 right-3 w-8 h-8 rounded-full flex items-center justify-center text-white/80 hover:text-white hover:bg-white/15 transition"
                            aria-label="Zatvori">&#10005;</button>
                    <p class="text-xs font-extrabold uppercase tracking-widest text-green-100 mb-1">Što je novo!</p>
                    <h3 class="text-lg font-bold mb-1">{{ $novost['title'] }}</h3>
                    <p class="text-sm text-green-50 leading-relaxed mb-4">{{ $novost['opis'] ?? $novost['excerpt'] }}</p>
                    <a href="{{ route('novost', $novost['slug']) }}" class="inline-flex items-center gap-1.5 bg-white text-green-700 hover:bg-green-50 font-semibold text-sm px-4 py-2 rounded-lg transition">Više <span aria-hidden="true">→</span></a>
                    <a href="{{ route('novosti') }}" class="ml-3 text-sm text-green-50 hover:text-white underline underline-offset-2">Sve novosti</a>
                </div>
            @endif

            {{-- Karta mojih parcela — odmah ispod novosti --}}
            @php
                $parcele = auth()->user()->parcele()->aktivne()->with(['kulture' => fn($q) => $q->orderByDesc('godina')->orderBy('naziv')])->orderBy('arkod_broj')->get();
            @endphp
            @if($parcele->isNotEmpty())
                @include('partials.na-parceli')
            @endif
            @if($parcele->isNotEmpty())
            {{-- Karta svih parcela (oblik iz ARKOD-a; parcele bez spremljenog oblika dohvate se u pozadini) --}}
            @php
                $zaKartu = $parcele->map(fn ($p) => [
                    'id'      => $p->id,
                    'arkod'   => $p->arkod_broj,
                    'naziv'   => $p->rucno_ucrtana ? null : $p->naziv,
                    'poligon' => $p->arkod_poligon,
                    'ha'      => (float) $p->povrsina_ha,
                    'kulture' => $p->kulture->whereNull('zavrsena_at')->pluck('naziv')->join(', '),
                    'popis'   => $p->kulture->whereNull('zavrsena_at')->pluck('naziv')->map(fn ($n) => trim($n))->filter()->unique()->values(),
                    'url'     => route('parcela.arkod', $p),
                    // NDVI: zadnja vrijednost i snimka (slika je spremljena noćnim dohvatom, okvir = granice slike)
                    'ndvi'    => $p->ndvi_datum && $p->arkod_poligon ? [
                        'v'     => round((float) $p->ndvi_zadnji, 2),
                        'datum' => $p->ndvi_datum->format('d.m.Y.'),
                        'slika' => route('parcela.ndvi.slika', [$p, $p->ndvi_datum->toDateString()]),
                        'url'   => route('parcela.ndvi', $p),
                        'okvir' => (fn ($o) => [[$o[0], $o[1]], [$o[2], $o[3]]])(\App\Support\Copernicus::okvir($p->arkod_poligon)),
                    ] : null,
                ])->values();
                $ndviGraf = \App\Support\NdviGraf::zaKartu($parcele);
            @endphp
            @include('partials.karta')
            <div class="bg-white shadow-sm rounded-xl p-6"
                 x-data="dashKarta(@js($zaKartu))" x-init="pokreni($refs.karta)">
                <p class="text-sm text-gray-600 mb-2">Dobrodošli, <span class="font-semibold text-gray-800">{{ auth()->user()->naziv_gospodarstva ?: auth()->user()->name }}</span></p>
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-semibold text-gray-700">Karta mojih parcela</h3>
                    <span class="text-xs text-gray-400" x-text="status"></span>
                </div>
                {{-- Prognoza za 5 dana za središte karte (Open-Meteo); prati pomicanje karte.
                     Dok se učitava, kostur iste visine drži mjesto (stranica ne skoči); ako prognoza ne stigne, blok se skrije. --}}
                <div class="mb-4" x-show="prognozaStanje !== 'nema'">
                    <div class="flex items-baseline justify-between mb-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-gray-500">Prognoza za područje na karti</span>
                        <span class="hidden sm:inline text-[11px] text-gray-400">Prskanje povoljno: vjetar &lt; 15 km/h, kiša &lt; 40 %, bez mraza, 5–30 °C</span>
                    </div>
                    {{-- kostur: ista oznaka kao prava kartica, sadržaj nevidljiv --}}
                    <div class="sm:hidden" x-show="! prognoza.length" aria-hidden="true">
                        <div class="rounded-2xl ring-1 ring-gray-200 bg-gray-100 animate-pulse px-14 py-4">
                            <div class="invisible">
                                <div class="flex items-center justify-between">
                                    <div><p class="text-sm font-bold">danas</p><p class="text-xs">vedro</p></div>
                                    <span class="text-5xl leading-none">☀️</span>
                                </div>
                                <p class="mt-2"><b class="text-3xl">10°</b> <span class="text-lg">2°</span></p>
                                <div class="mt-2 grid grid-cols-2 gap-2 text-xs"><span>💧 0,0 mm</span><span>💨 vjetar</span></div>
                                <div class="mt-3 text-xs font-semibold rounded-lg px-2.5 py-1 inline-block">Povoljno za prskanje ✓</div>
                            </div>
                        </div>
                        <div class="mt-2 flex justify-center gap-1.5"><span class="h-1.5 w-6 rounded-full bg-gray-200"></span>@for($k = 1; $k < 5; $k++)<span class="h-1.5 w-1.5 rounded-full bg-gray-200"></span>@endfor</div>
                    </div>
                    <div class="hidden sm:grid grid-cols-5 gap-2" x-show="! prognoza.length" aria-hidden="true">
                        @for($k = 0; $k < 5; $k++)
                            <div class="rounded-lg border border-gray-200 bg-gray-100 animate-pulse px-3 py-2 text-sm">
                                <div class="invisible">
                                    <div class="flex items-center justify-between"><span class="font-semibold">danas</span><span class="text-xl">☀️</span></div>
                                    <div><b>10°</b> 2°</div>
                                    <div class="text-xs">0,0 mm · 0 %</div>
                                    <div class="text-xs">vjetar 0 km/h</div>
                                    <div class="mt-1 text-[11px] font-semibold rounded px-1.5 py-0.5 inline-block">za prskanje ✓</div>
                                </div>
                            </div>
                        @endfor
                    </div>
                    {{-- mobitel: jedan veći dan, strelice, povlačenje prstom i sama se vrti svakih 7 s --}}
                    <div class="sm:hidden" x-show="prognoza.length" x-cloak x-data="{
                            i: 0, t: null, x0: null,
                            init() { this.kreni() },
                            destroy() { clearInterval(this.t) },
                            kreni() {
                                clearInterval(this.t);
                                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                                this.t = setInterval(() => { if (! document.hidden && this.prognoza.length) this.i = (this.i + 1) % this.prognoza.length }, 7000);
                            },
                            idi(k) { const n = this.prognoza.length; if (! n) return; this.i = (this.i + k + n) % n; this.kreni() },
                        }" x-effect="if (i >= prognoza.length) i = 0">
                        <div class="relative">
                            <div class="overflow-hidden rounded-2xl ring-1 ring-gray-200"
                                 @touchstart.passive="x0 = $event.touches[0].clientX"
                                 @touchend="if (x0 !== null) { const dx = $event.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) idi(dx < 0 ? 1 : -1); x0 = null }">
                                <div class="flex transition-transform duration-500 ease-out" :style="'transform: translateX(-' + (i * 100) + '%)'">
                                    <template x-for="d in prognoza" :key="'m' + d.datum">
                                        <div class="w-full shrink-0 px-14 py-4 bg-gradient-to-br from-white to-green-50/60">
                                            <div class="flex items-center justify-between">
                                                <div>
                                                    <p class="text-sm font-bold uppercase tracking-wide text-gray-700" x-text="d.dan"></p>
                                                    <p class="text-xs text-gray-500 first-letter:uppercase" x-text="d.opis"></p>
                                                </div>
                                                <span class="text-5xl leading-none" :title="d.opis" x-text="d.ikona"></span>
                                            </div>
                                            <p class="mt-2 text-gray-900"><b class="text-3xl" x-text="d.max + '°'"></b> <span class="text-lg text-gray-400" x-text="d.min + '°'"></span></p>
                                            <div class="mt-2 grid grid-cols-2 gap-2 text-xs text-gray-600">
                                                <span>💧 <span x-text="d.kisa + ' mm · ' + d.vjerojatnost + ' %'"></span></span>
                                                <span>💨 <span x-text="'vjetar ' + d.vjetar + ' km/h'"></span></span>
                                            </div>
                                            <div class="mt-3 text-xs font-semibold rounded-lg px-2.5 py-1 inline-block"
                                                 :class="d.prskanje ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800'"
                                                 x-text="d.prskanje ? 'Povoljno za prskanje ✓' : 'Nije za prskanje: ' + d.razlog"></div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                            <button type="button" @click="idi(-1)" aria-label="Prethodni dan"
                                    class="absolute left-2 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white shadow ring-1 ring-black/10 flex items-center justify-center text-gray-700 active:scale-95">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                            </button>
                            <button type="button" @click="idi(1)" aria-label="Sljedeći dan"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white shadow ring-1 ring-black/10 flex items-center justify-center text-gray-700 active:scale-95">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            </button>
                        </div>
                        <div class="mt-2 flex justify-center gap-1.5">
                            <template x-for="(d, k) in prognoza" :key="'t' + d.datum">
                                <button type="button" @click="i = k; kreni()" :aria-label="d.dan"
                                        class="h-1.5 rounded-full transition-all" :class="k === i ? 'w-6 bg-green-700' : 'w-1.5 bg-gray-300'"></button>
                            </template>
                        </div>
                    </div>
                    <div class="hidden sm:grid grid-cols-5 gap-2" x-show="prognoza.length" x-cloak>
                        <template x-for="d in prognoza" :key="d.datum">
                            <div class="rounded-lg border border-gray-200 px-3 py-2 text-sm">
                                <div class="flex items-center justify-between">
                                    <span class="font-semibold text-gray-700" x-text="d.dan"></span>
                                    <span class="text-xl" :title="d.opis" x-text="d.ikona"></span>
                                </div>
                                <div class="text-gray-800"><b x-text="d.max + '°'"></b> <span class="text-gray-400" x-text="d.min + '°'"></span></div>
                                <div class="text-xs text-gray-500"><span x-text="d.kisa + ' mm'"></span> · <span x-text="d.vjerojatnost + ' %'"></span></div>
                                <div class="text-xs text-gray-500" x-text="'vjetar ' + d.vjetar + ' km/h'"></div>
                                <div class="mt-1 text-[11px] font-semibold rounded px-1.5 py-0.5 inline-block"
                                     :class="d.prskanje ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800'"
                                     x-text="d.prskanje ? 'za prskanje ✓' : 'nije za prskanje: ' + d.razlog"></div>
                            </div>
                        </template>
                    </div>
                </div>
                {{-- okvir karte: gumb za cijeli zaslon (Fullscreen API; na iPhoneu karta prekrije stranicu) --}}
                <div x-ref="okvir" :class="puni && 'karta-puni'" class="relative sm:h-[28rem]"
                     @keydown.escape.window="puni && cijeliZaslon()">
                    <div x-ref="karta" class="dash-karta h-[28rem] sm:h-full w-full rounded-lg ring-1 ring-gray-200 bg-gray-100"></div>
                    {{-- filter po kulturi (gore lijevo, gdje je bio zoom; zoom je dolje desno iznad trake s izvorima) --}}
                    <div x-show="kulture.length" x-cloak class="absolute top-3 left-3 z-[1001] max-w-[calc(100%-9rem)]">
                        <label for="filterKulture" class="sr-only">Prikaži kulturu</label>
                        <select id="filterKulture" x-model="kultura" @change="filtriraj()"
                                class="w-full max-w-xs truncate rounded-lg border-0 bg-white/95 py-2 pl-3 pr-8 text-sm font-medium text-gray-800 shadow ring-1 ring-black/10 focus:ring-2 focus:ring-green-600">
                            <option value="">Sve kulture</option>
                            <template x-for="k in kulture" :key="k.naziv">
                                <option :value="k.naziv" x-text="k.naziv + ' (' + k.ha.toFixed(2).replace('.', ',') + ' ha)'"></option>
                            </template>
                        </select>
                    </div>
                    {{-- popis prikazanih parcela (ime – ARKOD): na računalu dolje lijevo na karti, na mobitelu ispod karte (u cijelom zaslonu opet na karti); klik približi parcelu --}}
                    <div x-show="vidljive.length" x-cloak :class="kultura ? 'sm:w-56' : 'sm:w-80'"
                         class="dash-popis mt-2 max-h-60 w-full overflow-y-auto sm:absolute sm:bottom-3 sm:left-3 sm:z-[1001] sm:mt-0 sm:max-h-[45%] sm:max-w-[calc(100%-5rem)] rounded-lg bg-white/80 p-2 text-sm sm:text-xs text-gray-800 shadow ring-1 ring-black/10 backdrop-blur-sm">
                        <div class="mb-1 px-1 text-[11px] font-semibold uppercase tracking-wide text-gray-500"
                             x-text="(kultura || 'Sve parcele') + ' · ' + vidljive.length"></div>
                        <ul>
                            <template x-for="p in vidljive" :key="p.id">
                                <li>
                                    <button type="button" @click="pokaziParcelu(p)"
                                            class="flex w-full items-baseline justify-between gap-2 rounded px-1 py-1 sm:py-0.5 text-left hover:bg-green-50">
                                        <span class="min-w-0 flex-1 truncate"><span class="font-medium" x-text="p.naziv || p.arkod"></span><span x-show="! kultura && p.kultura" class="text-gray-500" x-text="' · ' + p.kultura"></span></span>
                                        <span x-show="! ndvi" class="shrink-0 tabular-nums text-gray-500" x-text="p.naziv ? p.arkod : ''"></span>
                                        <span x-show="ndvi" class="shrink-0 tabular-nums font-semibold" :style="'color:' + ndviBoja(p.ndvi)" x-text="p.ndvi === null ? '–' : ndviBroj(p.ndvi)"></span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </div>
                    <button type="button" @click="cijeliZaslon()" :title="puni ? 'Zatvori cijeli zaslon (Esc)' : 'Karta preko cijelog zaslona'"
                            class="absolute top-3 right-3 z-[1001] inline-flex items-center gap-1.5 rounded-lg bg-white/95 px-3 py-2 text-sm font-medium text-gray-800 shadow ring-1 ring-black/10 hover:bg-white">
                        <svg x-show="! puni" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
                        <svg x-show="puni" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/></svg>
                        <span x-text="puni ? 'Zatvori' : 'Cijeli zaslon'"></span>
                    </button>
                    {{-- NDVI sa satelita: obojana zadnja snimka preko svake prikazane parcele (prati filter kultura) + legenda --}}
                    <div x-show="imaNdvi" x-cloak class="absolute top-14 right-3 z-[1001] flex flex-col items-end gap-2">
                        <button type="button" @click="prikaziNdvi(! ndvi)" :aria-pressed="ndvi"
                                title="Obojana satelitska snimka zelenila (NDVI) preko parcela"
                                :class="ndvi ? 'bg-green-700 text-white ring-green-800' : 'bg-white/95 text-gray-800 ring-black/10 hover:bg-white'"
                                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium shadow ring-1">
                            <span aria-hidden="true">🛰</span> NDVI
                        </button>
                        <div x-show="ndvi" x-cloak class="w-44 sm:w-64 rounded-lg bg-white/90 p-2 text-[11px] text-gray-700 shadow ring-1 ring-black/10 backdrop-blur-sm">
                            <div class="h-2.5 rounded" style="background: linear-gradient(to right, #c49a6c, #ecd27a, #c9df6a, #8cc84b, #4fa83d, #1f7a2e, #0b4f1d)"></div>
                            <div class="mt-0.5 flex justify-between tabular-nums text-gray-500"><span>0</span><span>0,5</span><span>1</span></div>
                            <div class="mt-0.5 flex justify-between"><span>golo tlo</span><span>bujno</span></div>
                            <div class="mt-1 flex items-center gap-1.5"><span class="inline-block h-2.5 w-2.5 rounded-sm bg-gray-300"></span>oblak na snimci</div>
                            <p class="mt-1 leading-snug text-gray-500 sm:hidden">Zadnja snimka bez oblaka. Klik na parcelu otvara njezin NDVI.</p>
                        </div>
                        {{-- mali graf kroz godinu za prikazane parcele (na računalu i tabletu; na mobitelu je ispod karte) --}}
                        @if($ndviGraf)
                            <div x-show="ndvi" x-cloak class="hidden sm:block w-64 rounded-lg bg-white/90 p-2 text-[11px] text-gray-700 shadow ring-1 ring-black/10 backdrop-blur-sm">
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="font-semibold truncate" x-text="'NDVI ' + (kultura || 'sve parcele')"></span>
                                    <span class="shrink-0 flex items-center gap-2 text-[10px] text-gray-500">
                                        <span class="flex items-center gap-1"><span class="inline-block w-3 border-t-2 border-green-700"></span>{{ $ndviGraf['godina'] }}.</span>
                                        <span class="flex items-center gap-1"><span class="inline-block w-3 border-t-2 border-dashed border-gray-400"></span>{{ $ndviGraf['godina'] - 1 }}.</span>
                                    </span>
                                </div>
                                @foreach($ndviGraf['grafovi'] as $k => $g)
                                    <div x-show="kultura === @js($k)" @if($k !== '') x-cloak @endif class="mt-1">{!! $g['mali'] !!}</div>
                                @endforeach
                                <p x-show="! @js(array_keys($ndviGraf['grafovi'])).includes(kultura)" x-cloak class="mt-1 text-gray-500">Za ovu kulturu još nema satelitskih podataka.</p>
                            </div>
                        @endif
                    </div>
                    {{-- mobitel: karta je zaključana da prst pomiče stranicu, a ne kartu; pomiče se tek nakon klika (u cijelom zaslonu uvijek).
                         Okvir na mobitelu sadrži i popis parcela ispod karte (h-28rem), pa se gumb veže na vrh: dolje lijevo na karti, iznad trake s izvorima.
                         Na tabletu (sm+) je dolje lijevo popis parcela, pa gumb ide ispod filtera kultura. --}}
                    <button type="button" x-show="dodir && ! puni" x-cloak @click="pomicanje(! pomice)"
                            :class="pomice ? 'bg-green-700 text-white ring-green-800' : 'bg-white/95 text-gray-800 ring-black/10'"
                            class="absolute top-[22rem] sm:top-16 left-3 z-[1001] inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium shadow ring-1">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18M3 12h18M12 3l-3 3M12 3l3 3M12 21l-3-3M12 21l3-3M3 12l3-3M3 12l3 3M21 12l-3-3M21 12l-3 3"/></svg>
                        <span x-text="pomice ? 'Zaključaj kartu' : 'Pomakni kartu'"></span>
                    </button>
                </div>
                <p class="mt-2 text-xs text-gray-400"><span x-show="! dodir">Kotačićem miša ili gumbima +/− zumirate, povlačenjem pomičete kartu.</span><span x-show="dodir" x-cloak>Kartu pomičete nakon klika na Pomakni kartu ili u cijelom zaslonu, a gumbima +/− zumirate.</span> <span x-show="! ndvi">Klik na parcelu prikazuje kulture.</span><span x-show="ndvi" x-cloak>Klik na parcelu otvara njezin NDVI.</span> Prognoza: <a href="https://open-meteo.com/" target="_blank" rel="noopener" class="underline">Open-Meteo</a>.</p>
                {{-- NDVI kroz godinu za prikazane parcele (prosjek po površini; prati filter kultura) --}}
                @if($ndviGraf)
                    <div x-show="ndvi" x-cloak class="mt-5 border-t border-gray-100 pt-4 sm:hidden">
                        <div class="flex flex-wrap items-baseline justify-between gap-2 mb-2">
                            <h4 class="text-sm font-semibold text-gray-700">NDVI kroz {{ $ndviGraf['godina'] }}. · <span x-text="kultura || 'sve parcele'"></span></h4>
                            <span class="flex items-center gap-3 text-xs text-gray-500">
                                <span class="flex items-center gap-1"><span class="inline-block w-5 border-t-2 border-green-700"></span>{{ $ndviGraf['godina'] }}.</span>
                                <span class="flex items-center gap-1"><span class="inline-block w-5 border-t-2 border-dashed border-gray-400"></span>{{ $ndviGraf['godina'] - 1 }}.</span>
                            </span>
                        </div>
                        @foreach($ndviGraf['grafovi'] as $k => $g)
                            <div x-show="kultura === @js($k)" @if($k !== '') x-cloak @endif>{!! $g['veliki'] !!}</div>
                        @endforeach
                        <p x-show="! @js(array_keys($ndviGraf['grafovi'])).includes(kultura)" x-cloak class="text-sm text-gray-500">Za parcele s ovom kulturom još nema satelitskih podataka.</p>
                        <p class="mt-1 text-[11px] text-gray-400">Prosjek prikazanih parcela po danu snimke, prema površini. Za graf jedne parcele kliknite na nju.</p>
                    </div>
                @endif
            </div>
            <script>
                function dashKarta(parcele) {
                    // NDVI slike drže se izvan Alpinea (bez reaktivnog omotača) i na "sirovoj" Leaflet karti
                    const sirovo = (x) => (window.Alpine && Alpine.raw) ? Alpine.raw(x) : x;
                    let ndviSloj = null;
                    return {
                        status: '',
                        prognoza: [],
                        prognozaStanje: 'ucitava',   // ucitava | ok | nema
                        puni: false,
                        dodir: window.matchMedia('(pointer: coarse)').matches,   // mobitel/tablet: karta zaključana dok se ne klikne "Pomakni kartu"
                        pomice: false,
                        _map: null,
                        _sloj: null,
                        kultura: '',
                        // NDVI sloj: zapamćen izbor (localStorage), slike samo za parcele koje imaju snimku
                        ndvi: false,
                        imaNdvi: parcele.some(p => p.ndvi),
                        // popis kultura za filter: naziv + ukupna površina parcela na kojima je (abecedno)
                        kulture: Object.values(parcele.reduce((a, p) => {
                            (p.popis || []).forEach(n => { a[n] = a[n] || { naziv: n, ha: 0 }; a[n].ha += p.ha || 0; });
                            return a;
                        }, {})).sort((x, y) => x.naziv.localeCompare(y.naziv, 'hr')),

                        // parcele za popis dolje lijevo (prate filter), abecedno po imenu pa ARKOD broju
                        get vidljive() {
                            return parcele
                                .filter(p => !this.kultura || (p.popis || []).includes(this.kultura))
                                .map(p => ({ id: p.id, naziv: p.naziv, arkod: p.arkod, kultura: (p.popis || []).join(', '), ndvi: p.ndvi ? p.ndvi.v : null }))
                                .sort((a, b) => String(a.naziv || a.arkod).localeCompare(String(b.naziv || b.arkod), 'hr', { numeric: true }));
                        },

                        pokaziParcelu(stavka) {
                            const p = parcele.find(x => x.id === stavka.id);
                            if (this.ndvi && p && p.ndvi) { window.location.href = p.ndvi.url; return; }
                            if (!p || !p._poligon || !this._map) return;
                            this._map.fitBounds(p._poligon.getBounds(), { padding: [60, 60], maxZoom: 17 });
                            p._poligon.openPopup();
                            // na mobitelu je popis ispod karte: vrati pogled na kartu
                            if (!this.puni && window.matchMedia('(max-width: 639.98px)').matches) {
                                this.$refs.karta.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                        },

                        // ista ljestvica kao Copernicus::boja (PHP) i slika
                        ndviBoja(v) {
                            if (v === null || v === undefined) return '#9ca3af';
                            return v < 0.15 ? '#a8784a' : v < 0.3 ? '#b8962a' : v < 0.5 ? '#7fa834' : v < 0.7 ? '#3f8f2f' : '#1f7a2e';
                        },
                        ndviBroj(v) { return v.toFixed(2).replace('.', ','); },
                        oznaka(p) {
                            const esc = this._esc;
                            let t = p.naziv ? esc(p.naziv) + '<span class="agro-oznaka-arkod">' + esc(p.arkod) + '</span>' : esc(p.arkod);
                            if (this.ndvi && p.ndvi) t += '<span class="agro-oznaka-arkod">NDVI ' + this.ndviBroj(p.ndvi.v) + '</span>';
                            return t;
                        },
                        // uključi/isključi NDVI: slike preko parcela, prozirni poligoni s bijelim rubom, vrijednost u oznaci
                        prikaziNdvi(da) {
                            this.ndvi = da && this.imaNdvi;
                            try { localStorage.setItem('agro-dash-ndvi', this.ndvi ? '1' : '0'); } catch (e) {}
                            if (!this._map) return;
                            const karta = sirovo(this._map), sloj = sirovo(this._sloj);
                            if (!ndviSloj) {
                                // vlastiti sloj ispod poligona (overlayPane je 400), da rub i klik na parcelu ostanu iznad slike
                                karta.createPane('ndvi').style.zIndex = 350;
                                ndviSloj = L.layerGroup();
                                // nakon svakog zuma i pomaka slike se ponovno smjeste na granice parcela
                                karta.on('zoomend moveend viewreset resize', () => ndviSloj.eachLayer(o => o._map && o._reset && o._reset()));
                            }
                            ndviSloj.clearLayers();
                            parcele.forEach(p => {
                                if (!p._poligon) return;
                                p._poligon.setStyle(this.ndvi && p.ndvi
                                    ? { color: '#ffffff', weight: 2, fillOpacity: 0 }
                                    : { color: '#86bc25', weight: 2.5, fillOpacity: 0.3 });
                                p._poligon.setTooltipContent(this.oznaka(p));
                                if (this.ndvi && p.ndvi && sloj.hasLayer(p._poligon)) {
                                    if (!p._ndviSlika) p._ndviSlika = L.imageOverlay(p.ndvi.slika, p.ndvi.okvir, { opacity: 0.9, interactive: false, pane: 'ndvi' });
                                    ndviSloj.addLayer(p._ndviSlika);
                                }
                            });
                            if (this.ndvi) ndviSloj.addTo(karta);
                            else ndviSloj.remove();
                        },

                        // prikaži samo parcele s odabranom kulturom i centriraj kartu na njih
                        filtriraj(centriraj = true) {
                            if (!this._map || !this._sloj) return;
                            const sloj = this._sloj;
                            parcele.forEach(p => {
                                if (!p._poligon) return;
                                const vidi = !this.kultura || (p.popis || []).includes(this.kultura);
                                if (vidi && !sloj.hasLayer(p._poligon)) sloj.addLayer(p._poligon);
                                if (!vidi && sloj.hasLayer(p._poligon)) sloj.removeLayer(p._poligon);
                            });
                            if (centriraj && sloj.getLayers().length) this._map.fitBounds(sloj.getBounds(), { padding: [40, 40], maxZoom: 16 });
                            if (this.ndvi) this.prikaziNdvi(true);
                        },

                        // prst pomiče i zumira kartu samo kad je otključana (ili u cijelom zaslonu)
                        pomicanje(da) {
                            this.pomice = da;
                            const m = this._map;
                            if (!m || !this.dodir) return;
                            const ukljuci = da || this.puni;
                            ['dragging', 'touchZoom', 'doubleClickZoom'].forEach(h => m[h] && (ukljuci ? m[h].enable() : m[h].disable()));
                        },

                        cijeliZaslon() {
                            this.puni = ! this.puni;
                            this.pomicanje(false);   // u cijelom zaslonu karta se uvijek pomiče, nakon izlaska opet zaključana
                            const okvir = this.$refs.okvir;
                            if (this.puni) {
                                document.body.style.overflow = 'hidden';
                                if (okvir.requestFullscreen) okvir.requestFullscreen().catch(() => {});
                            } else {
                                document.body.style.overflow = '';
                                if (document.fullscreenElement) document.exitFullscreen().catch(() => {});
                            }
                            setTimeout(() => this._map && this._map.invalidateSize(), 200);
                        },
                        zadnjeSrediste: null,

                        // WMO šifra vremena → ikona i opis
                        vrijeme(kod) {
                            if (kod === 0) return ['☀️', 'vedro'];
                            if (kod <= 2) return ['🌤️', 'pretežno sunčano'];
                            if (kod === 3) return ['☁️', 'oblačno'];
                            if (kod <= 48) return ['🌫️', 'magla'];
                            if (kod <= 57) return ['🌦️', 'rosulja'];
                            if (kod <= 67) return ['🌧️', 'kiša'];
                            if (kod <= 77) return ['🌨️', 'snijeg'];
                            if (kod <= 82) return ['🌧️', 'pljuskovi'];
                            if (kod <= 86) return ['🌨️', 'snježni pljuskovi'];
                            return ['⛈️', 'grmljavina'];
                        },

                        // dan za prskanje: bez jačeg vjetra i kiše, bez mraza, ni prehladno ni prevruće (djelovanje sredstava, isparavanje)
                        ocjenaPrskanja(vjetar, kisa, min, max) {
                            const razlozi = [];
                            if (vjetar >= 15) razlozi.push('vjetar');
                            if (kisa >= 40) razlozi.push('kiša');
                            if (min < 0) razlozi.push('mraz');
                            else if (max < 5) razlozi.push('hladno');
                            if (max > 30) razlozi.push('vruće');
                            return { prskanje: razlozi.length === 0, razlog: razlozi.join(', ') };
                        },

                        ucitajPrognozu(srediste) {
                            // ne ponavljaj za pomak manji od ~5 km
                            if (this.zadnjeSrediste && this.zadnjeSrediste.distanceTo(srediste) < 5000) return;
                            this.zadnjeSrediste = srediste;
                            const url = 'https://api.open-meteo.com/v1/forecast?latitude=' + srediste.lat.toFixed(3) + '&longitude=' + srediste.lng.toFixed(3)
                                + '&daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max,wind_speed_10m_max'
                                + '&timezone=Europe%2FZagreb&forecast_days=5';
                            const dani = ['ned', 'pon', 'uto', 'sri', 'čet', 'pet', 'sub'];
                            fetch(url).then(r => r.ok ? r.json() : null).then(j => {
                                if (!j || !j.daily) { if (! this.prognoza.length) this.prognozaStanje = 'nema'; return; }
                                this.prognozaStanje = 'ok';
                                const d = j.daily;
                                this.prognoza = d.time.map((datum, i) => {
                                    const [ikona, opis] = this.vrijeme(d.weather_code[i]);
                                    const vjetar = Math.round(d.wind_speed_10m_max[i]);
                                    const vjerojatnost = d.precipitation_probability_max[i] ?? 0;
                                    return {
                                        datum, ikona, opis, vjetar, vjerojatnost,
                                        dan: i === 0 ? 'danas' : dani[new Date(datum + 'T12:00:00').getDay()] + ' ' + datum.slice(8, 10) + '.' + datum.slice(5, 7) + '.',
                                        max: Math.round(d.temperature_2m_max[i]), min: Math.round(d.temperature_2m_min[i]),
                                        kisa: (d.precipitation_sum[i] ?? 0).toFixed(1).replace('.', ','),
                                        ...this.ocjenaPrskanja(vjetar, vjerojatnost, d.temperature_2m_min[i], d.temperature_2m_max[i]),
                                    };
                                });
                            }).catch(() => { if (! this.prognoza.length) this.prognozaStanje = 'nema'; });
                        },

                        pokreni(el) {
                            const map = agroKarta.karta(el, { scrollWheelZoom: 'center' });
                            this._map = map;
                            map.zoomControl.setPosition('bottomright');   // gore lijevo je filter kultura
                            this.pomicanje(false);
                            // izlaz iz cijelog zaslona tipkom Esc (preglednik) vrati kartu na mjesto
                            document.addEventListener('fullscreenchange', () => {
                                if (! document.fullscreenElement && this.puni) { this.puni = false; this.pomicanje(false); document.body.style.overflow = ''; setTimeout(() => map.invalidateSize(), 200); }
                            });
                            map.setView([45.1, 16.4], 7);   // Hrvatska dok se parcele ne učitaju
                            const sloj = L.featureGroup().addTo(map);
                            this._sloj = sloj;
                            const esc = this._esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
                            const crtaj = (p) => {
                                if (!p.poligon) return;
                                p._poligon = L.polygon(p.poligon, { color: '#86bc25', weight: 2.5, fillOpacity: 0.3 })
                                    // ime parcele, ispod ARKOD broj (bez vlastitog imena samo ARKOD broj; ručno ucrtana ima ime u arkod)
                                    .bindTooltip(this.oznaka(p), { permanent: true, direction: 'center', className: 'agro-oznaka' })
                                    .bindPopup(`<b>ARKOD ${esc(p.arkod)}</b>${p.naziv ? ' · ' + esc(p.naziv) : ''}<br>${p.ha.toFixed(2).replace('.', ',')} ha<br>${esc(p.kulture) || 'bez aktivnih kultura'}`
                                        + (p.ndvi ? `<br>🛰 NDVI <b style="color:${this.ndviBoja(p.ndvi.v)}">${this.ndviBroj(p.ndvi.v)}</b> <span style="color:#6b7280">(${esc(p.ndvi.datum)})</span><br><a href="${esc(p.ndvi.url)}">NDVI detalji →</a> · ` : '<br>')
                                        + `<a href="{{ route('parcele') }}">Parcele &amp; Kulture →</a>`);
                                // u NDVI prikazu klik vodi na NDVI stranicu parcele (umjesto oblačića)
                                p._poligon.on('click', () => { if (this.ndvi && p.ndvi) { p._poligon.closePopup(); window.location.href = p.ndvi.url; } });
                                if (!this.kultura || (p.popis || []).includes(this.kultura)) p._poligon.addTo(sloj);
                            };
                            // prognoza odmah za središte parcela, ne čeka kraj pomicanja karte
                            const prilagodi = () => { if (sloj.getLayers().length) { map.fitBounds(sloj.getBounds(), { padding: [40, 40], maxZoom: 16 }); this.ucitajPrognozu(sloj.getBounds().getCenter()); } };
                            let odgoda;
                            map.on('moveend', () => { clearTimeout(odgoda); odgoda = setTimeout(() => { if (sloj.getLayers().length) this.ucitajPrognozu(map.getCenter()); }, 600); });

                            parcele.forEach(crtaj);
                            prilagodi();
                            let zapamceno = false;
                            try { zapamceno = localStorage.getItem('agro-dash-ndvi') === '1'; } catch (e) {}
                            if (zapamceno) this.prikaziNdvi(true);

                            const bez = parcele.filter(p => !p.poligon);
                            if (!bez.length) return;
                            this.status = 'Tražim ' + bez.length + ' parcela u ARKOD-u…';
                            Promise.all(bez.map(p => fetch(p.url, { headers: { Accept: 'application/json' } })
                                .then(r => r.ok ? r.json() : null).catch(() => null)
                                .then(d => { if (d && d.poligon) { p.poligon = d.poligon; crtaj(p); return true; } return false; })))
                                .then(rez => {
                                    const nema = rez.filter(x => !x).length;
                                    this.status = nema ? nema + ' parcela nije pronađeno u ARKOD-u' : '';
                                    prilagodi();
                                    if (! sloj.getLayers().length) this.prognozaStanje = 'nema';   // nijedna parcela na karti → nema ni prognoze
                                });
                        },
                    };
                }
            </script>
            @else
                <a href="{{ route('parcele') }}" class="flex items-center gap-4 bg-white shadow-sm rounded-xl p-6 border border-dashed border-green-300 hover:bg-green-50 transition">
                    <span class="text-3xl" aria-hidden="true">&#128506;</span>
                    <span class="text-sm text-gray-600"><b class="block text-gray-900">Vaše parcele na karti</b>Dodajte prvu ARKOD parcelu i AgroLog će je pokazati na satelitskoj karti sa službenom površinom.</span>
                </a>
                <a href="{{ route('parcele', ['uvoz' => 1]) }}#uvoz-jz" class="mt-2 flex items-center gap-4 bg-white shadow-sm rounded-xl p-4 border border-dashed border-green-300 hover:bg-green-50 transition">
                    <span class="text-2xl" aria-hidden="true">&#128196;</span>
                    <span class="text-sm text-gray-600"><b class="block text-gray-900">Imate Jedinstveni zahtjev iz AGRONET-a?</b>Učitajte PDF i sve parcele uvezite odjednom.</span>
                </a>
            @endif

            @include('partials.oglas', ['mjesto' => 'dashboard'])

            {{-- Pregled gospodarstva: aktivnosti po mjesecima za razdoblje --}}
            @if($parcele->isNotEmpty())
                <livewire:dash-pregled />
            @endif

            {{-- Skladište: što je pri kraju ili u minusu (samo ako korisnik koristi skladište) --}}
            @if(auth()->user()->skladista()->exists())
                @php
                    $zaliha = \App\Support\Skladiste::stanje(auth()->user());
                    $viseSkladista = $zaliha->pluck('skladiste_id')->unique()->count() > 1;
                    $upozorenja = $zaliha->whereIn('status', ['minus', 'malo'])->sortBy(fn ($a) => $a['status'] === 'minus' ? 0 : 1);
                @endphp
                @if($upozorenja->isNotEmpty())
                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-5">
                        <div class="flex items-center justify-between gap-3 mb-3">
                            <h3 class="font-semibold text-amber-900">Skladište: pri kraju ili u minusu</h3>
                            <a href="{{ route('skladiste') }}" class="text-sm text-amber-800 underline underline-offset-2 whitespace-nowrap">Otvori skladište →</a>
                        </div>
                        <ul class="text-sm space-y-1">
                            @foreach($upozorenja->take(6) as $a)
                                <li class="flex justify-between gap-3">
                                    <span class="text-gray-800">{{ $a['naziv'] }}@if($viseSkladista) <span class="text-xs text-gray-500">· {{ $a['skladiste'] }}</span>@endif</span>
                                    <span class="font-semibold whitespace-nowrap {{ $a['status'] === 'minus' ? 'text-red-700' : 'text-amber-800' }}">{{ \App\Support\Skladiste::broj($a['stanje'], 3) }} {{ $a['jedinica'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                        @if($upozorenja->count() > 6)<p class="text-xs text-amber-800 mt-2">i još {{ $upozorenja->count() - 6 }}…</p>@endif
                    </div>
                @endif
            @endif

            {{-- Mehanizacija: istekli rokovi i oni unutar razdoblja podsjetnika --}}
            @php
                $hitniRokovi = \App\Support\Mehanizacija::aktivniRokovi(auth()->user())->filter(fn ($r) => $r->status !== 'ok');
            @endphp
            @if($hitniRokovi->isNotEmpty())
                <div class="bg-white border border-amber-200 rounded-xl p-5">
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <h3 class="font-semibold text-gray-900">Mehanizacija: rokovi</h3>
                        <a href="{{ route('mehanizacija') }}" class="text-sm text-green-700 underline underline-offset-2 whitespace-nowrap">Otvori mehanizaciju →</a>
                    </div>
                    <ul class="text-sm space-y-1">
                        @foreach($hitniRokovi->take(6) as $r)
                            <li class="flex justify-between gap-3">
                                <span class="text-gray-800">{{ $r->stroj->naziv }} <span class="text-gray-500">· {{ $r->opis }}</span></span>
                                <span class="font-semibold whitespace-nowrap {{ $r->status === 'istekao' ? 'text-red-700' : 'text-amber-800' }}">
                                    {{ $r->dana < 0 ? 'isteklo ' . $r->datum_isteka->format('d.m.Y.') : ($r->dana === 0 ? 'danas' : 'za ' . $r->dana . ' d. (' . $r->datum_isteka->format('d.m.Y.') . ')') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Kartice: brojka i mali graf --}}
            @include('partials.dash-kartice')

            {{-- Parcele i kulture --}}

            @if($parcele->isNotEmpty())
            <div class="bg-white shadow-sm rounded-xl p-6">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-semibold text-gray-700">Moje parcele</h3>
                    <span class="flex items-center gap-3"><a href="{{ route('parcele', ['uvoz' => 1]) }}#uvoz-jz" class="text-xs text-green-700 hover:underline">Uvezi iz zahtjeva (PDF)</a><a href="{{ route('parcele') }}" class="text-xs text-green-700 hover:underline">Upravljaj &rarr;</a></span>
                </div>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-xs text-gray-400 border-b">
                            <th class="text-left pb-1 font-medium">ARKOD</th>
                            <th class="text-right pb-1 font-medium">Površina</th>
                            <th class="text-left pb-1 pl-6 font-medium">Kulture</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($parcele as $parcela)
                        <tr class="border-b border-gray-50">
                            <td class="py-1.5 font-medium text-gray-800"><x-parcela :broj="$parcela->arkod_broj" :naziv="$parcela->rucno_ucrtana ? null : $parcela->naziv" /></td>
                            <td class="py-1.5 text-right text-gray-500">{{ number_format($parcela->povrsina_ha, 2) }} ha</td>
                            <td class="py-1.5 pl-6 text-gray-600">
                                {{ $parcela->kulture->map(fn($k) => $k->naziv.' ('.$k->godina.')')->join(', ') ?: '—' }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @endif

            {{-- Kontakt --}}
            <div class="bg-green-50 border border-green-200 rounded-xl p-6 text-sm text-gray-600">
                <p>
                    Za prijedloge, dodatke ili prijavu problema obratite se na:
                    <a href="mailto:info@on-click.hr" class="font-semibold text-green-700 hover:underline">info@on-click.hr</a>
                </p>
            </div>

        </div>
    </div>
</x-app-layout>
