{{--
    "Na parceli sam": GPS mobitela → parcela (unutar poligona ili najbliža) → brzi unos prskanja, gnojidbe, rada ili berbe
    s već odabranom kulturom, uz karence i trenutne uvjete za prskanje. Prikazuje se samo na mobitelu i tabletu (lg:hidden).
    $vrsta (neobavezno): 'prskanje' | 'gnojidba' | 'rad' | 'berba' — na stranici evidencije nudi samo tu radnju.
--}}
@php($vrsta = $vrsta ?? null)
<div x-data="{
        stanje: 'pocetno', poruka: '', parcele: [], uvjeti: null, tocnost: null,
        trazi() {
            if (! navigator.geolocation) { this.stanje = 'greska'; this.poruka = 'Ovaj uređaj ne daje lokaciju.'; return }
            this.stanje = 'trazim';
            navigator.geolocation.getCurrentPosition(async (pos) => {
                this.tocnost = Math.round(pos.coords.accuracy || 0);
                try {
                    const r = await fetch(@js(route('na-parceli')), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                        body: JSON.stringify({ lat: pos.coords.latitude, lng: pos.coords.longitude, tocnost: pos.coords.accuracy }),
                    });
                    if (! r.ok) throw new Error(r.status);
                    const d = await r.json();
                    this.parcele = d.parcele; this.uvjeti = d.uvjeti;
                    this.stanje = d.bez_karte ? 'bez_karte' : (d.parcele.length ? 'nadjeno' : 'nista');
                } catch (e) { this.stanje = 'greska'; this.poruka = 'Provjera nije uspjela. Provjerite internet pa pokušajte ponovno.' }
            }, (err) => {
                this.stanje = 'greska';
                this.poruka = err.code === 1
                    ? 'Lokacija nije dopuštena. Uključite lokaciju za AgroLog (postavke mobitela → Aplikacije → AgroLog → Dopuštenja) pa pokušajte ponovno.'
                    : 'Lokacija nije dostupna. Uključite GPS i pokušajte ponovno, po mogućnosti na otvorenom.';
            }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 30000 });
        },
        udaljenost(m) { return m >= 1000 ? (m / 1000).toFixed(1).replace('.', ',') + ' km' : m + ' m' },
     }"
     x-init="if (new URLSearchParams(location.search).has('na-parceli')) { $el.scrollIntoView({ block: 'start' }); trazi() }"
     class="lg:hidden rounded-xl border border-[#86bc25]/40 bg-white shadow-sm {{ $vrsta ? 'mb-4' : '' }}">

    <button type="button" @click="trazi()" :disabled="stanje === 'trazim'"
            class="flex w-full items-center gap-3 rounded-xl px-4 py-3 text-left">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#86bc25] text-xl text-[#022a20]" aria-hidden="true">📍</span>
        <span class="min-w-0 flex-1">
            <span class="block font-semibold text-gray-900">Na parceli sam</span>
            <span class="block text-xs text-gray-500" x-show="stanje !== 'trazim'">{{ $vrsta ? 'Prepoznaj parcelu po lokaciji i otvori unos' : 'Prepoznaj parcelu po lokaciji: brzi unos, karence i vrijeme za prskanje' }}</span>
            <span class="block text-xs text-gray-500" x-show="stanje === 'trazim'" x-cloak>Tražim lokaciju…</span>
        </span>
        <svg x-show="stanje === 'trazim'" x-cloak class="h-5 w-5 animate-spin text-[#86bc25]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 00-10-10" stroke="currentColor" stroke-width="3"/></svg>
    </button>

    <div x-show="stanje === 'greska'" x-cloak class="border-t px-4 py-3 text-sm text-red-700" x-text="poruka"></div>
    <div x-show="stanje === 'bez_karte'" x-cloak class="border-t px-4 py-3 text-sm text-gray-700">
        Vaše parcele još nisu na karti. <a href="{{ route('parcele') }}" class="font-semibold text-[#033b2c] underline">Dodajte ARKOD broj ili ucrtajte parcelu</a> pa će se prepoznavati po lokaciji.
    </div>
    <div x-show="stanje === 'nista'" x-cloak class="border-t px-4 py-3 text-sm text-gray-700">
        U krugu od {{ \App\Support\NaParceli::MAX_M / 1000 }} km nema vaših parcela<span x-show="tocnost"> (točnost lokacije <span x-text="tocnost"></span> m)</span>.
    </div>

    <template x-if="stanje === 'nadjeno'">
        <div class="space-y-3 border-t px-4 py-3">
            <template x-if="uvjeti">
                <div class="rounded-lg px-3 py-2 text-sm" :class="uvjeti.povoljno ? 'bg-green-50 text-green-900' : 'bg-amber-50 text-amber-900'">
                    <span class="font-semibold" x-text="uvjeti.povoljno ? '✅ Sada je povoljno za prskanje' : '⚠️ Prskanje se sada ne preporučuje (' + uvjeti.razlog + ')'"></span>
                    <span class="mt-0.5 block text-xs">
                        <span x-text="uvjeti.ikona + ' ' + uvjeti.temp + ' °C'"></span> ·
                        vjetar <span x-text="uvjeti.vjetar"></span> km/h (udari <span x-text="uvjeti.udari"></span>) ·
                        kiša u idućih 6 h: <span x-text="uvjeti.kisa_6h"></span> %
                    </span>
                </div>
            </template>

            <template x-for="(p, i) in parcele" :key="p.id">
                <div class="rounded-lg border border-gray-200 p-3">
                    <p class="text-xs font-semibold uppercase tracking-wide"
                       :class="p.unutra ? 'text-[#5a8a12]' : 'text-gray-500'"
                       x-text="p.unutra ? 'Nalazite se na parceli' : (i === 0 && p.blizu ? 'Najbliža parcela · ' + udaljenost(p.m) : 'U blizini · ' + udaljenost(p.m))"></p>
                    <p class="mt-0.5 font-semibold text-gray-900" x-text="p.oznaka"></p>

                    <template x-for="k in p.karence" :key="k.kultura + k.sredstvo">
                        <p class="mt-1 rounded bg-amber-50 px-2 py-1 text-xs text-amber-900">
                            ⏳ Karenca: <span x-text="k.sredstvo"></span> (<span x-text="k.kultura"></span>), berba od <strong x-text="k.do"></strong>
                        </p>
                    </template>

                    <p x-show="! p.kulture.length" class="mt-1 text-xs text-gray-500">Na parceli nema aktivne kulture. Dodajte je na stranici Parcele.</p>
                    <template x-for="k in p.kulture" :key="k.prskanje">
                        <div class="mt-2">
                            <p class="text-sm text-gray-700"><span x-text="k.naziv"></span> <span class="text-gray-400" x-text="'(' + k.ha + ' ha)'"></span></p>
                            <div class="mt-1 grid grid-cols-2 gap-2">
                                @if(! $vrsta || $vrsta === 'prskanje')
                                    <a :href="k.prskanje" class="rounded-lg bg-[#033b2c] px-3 py-2 text-center text-sm font-semibold text-white">Prskanje</a>
                                    <a x-show="k.ponovi" :href="k.ponovi" class="rounded-lg border border-[#033b2c] px-3 py-2 text-center text-sm font-semibold text-[#033b2c]">↻ Ponovi zadnje</a>
                                @endif
                                @if(! $vrsta || $vrsta === 'gnojidba')
                                    <a :href="k.gnojidba" class="rounded-lg border border-gray-300 px-3 py-2 text-center text-sm font-semibold text-gray-800">Gnojidba</a>
                                @endif
                                @if(! $vrsta || $vrsta === 'rad')
                                    <a :href="k.rad" class="rounded-lg border border-gray-300 px-3 py-2 text-center text-sm font-semibold text-gray-800">Rad</a>
                                @endif
                                @if(! $vrsta || $vrsta === 'berba')
                                    <a :href="k.berba" class="rounded-lg border border-gray-300 px-3 py-2 text-center text-sm font-semibold text-gray-800">Berba</a>
                                @endif
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </template>
</div>
