<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">🛰 NDVI · {{ \App\Models\Parcela::oznaka($parcela->arkod_broj, $parcela->rucno_ucrtana, $parcela->naziv) }}</h2>
            <a href="{{ route('parcele') }}" class="text-sm text-green-700 hover:underline">← Parcele</a>
        </div>
    </x-slot>

    <div class="py-3 sm:py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if(! $zadnje)
                <div class="bg-white shadow rounded-lg p-6 text-gray-700">
                    @if(! $parcela->arkod_poligon)
                        <p>Parcela nema spremljen oblik, pa se NDVI ne može izračunati. Provjerite ARKOD broj ili ucrtajte parcelu.</p>
                    @else
                        <p><b>Satelitski podaci još nisu dohvaćeni.</b> Dohvaćaju se svake noći, pa će se graf i snimka pojaviti najkasnije sutra ujutro.</p>
                    @endif
                </div>
            @else
                {{-- trenutno stanje --}}
                <div class="bg-white shadow rounded-lg p-5 grid gap-4 sm:grid-cols-3">
                    <div>
                        <div class="text-xs uppercase tracking-wide text-gray-500">Zadnja snimka bez oblaka</div>
                        <div class="flex items-baseline gap-2 mt-1">
                            <span class="text-4xl font-bold" style="color: {{ \App\Support\Copernicus::boja($zadnje->srednji) }}">{{ \App\Support\NdviDohvat::broj($zadnje->srednji) }}</span>
                            <span class="text-sm text-gray-600">{{ \App\Support\Copernicus::opis($zadnje->srednji) }}</span>
                        </div>
                        <div class="text-sm text-gray-500">{{ $zadnje->datum->format('d.m.Y.') }}</div>
                    </div>
                    <div>
                        <div class="text-xs uppercase tracking-wide text-gray-500">Isto doba prošle godine</div>
                        @if($lani)
                            <div class="flex items-baseline gap-2 mt-1">
                                <span class="text-2xl font-semibold text-gray-700">{{ \App\Support\NdviDohvat::broj($lani->srednji) }}</span>
                                <span class="text-sm font-semibold {{ $razlika >= 0 ? 'text-green-700' : 'text-red-600' }}">{{ $razlika >= 0 ? '▲' : '▼' }} {{ \App\Support\NdviDohvat::broj(abs($razlika)) }}</span>
                            </div>
                            <div class="text-sm text-gray-500">{{ $lani->datum->format('d.m.Y.') }}</div>
                        @else
                            <div class="text-sm text-gray-500 mt-2">Nema snimke bez oblaka za usporedbu.</div>
                        @endif
                    </div>
                    <div class="text-sm text-gray-600">
                        <div class="text-xs uppercase tracking-wide text-gray-500 mb-1">Raspon na parceli</div>
                        od {{ \App\Support\NdviDohvat::broj($zadnje->min) }} do {{ \App\Support\NdviDohvat::broj($zadnje->max) }}.
                        Velika razlika znači da dio polja zaostaje — pogledajte kartu.
                    </div>
                </div>

                {{-- karta sa snimkom --}}
                <div class="bg-white shadow rounded-lg overflow-hidden">
                    <div class="px-5 pt-4 pb-2 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-semibold text-gray-800">Snimka <span id="ndviNaslovDatum">{{ $odabrana->datum->format('d.m.Y.') }}</span> <span class="font-normal text-gray-500">· NDVI <span id="ndviNaslovBroj">{{ \App\Support\NdviDohvat::broj($odabrana->srednji) }}</span></span></h3>
                        <label class="text-sm text-gray-600 flex items-center gap-2">Prozirnost
                            <input type="range" min="0" max="100" value="85" id="ndviProzirnost" class="w-28 accent-green-700">
                        </label>
                    </div>
                    @include('partials.karta')
                    <div id="ndviKarta" class="h-[55vh] bg-gray-100"></div>
                    @php($niz = $snimke->sortBy('datum')->values())
                    <div class="px-5 pt-3 pb-3 border-t">
                        <div class="flex items-center justify-between gap-3 mb-2">
                            <button type="button" id="ndviNazad" class="shrink-0 w-10 h-10 rounded-full border border-gray-300 text-lg text-gray-700 hover:border-green-600 disabled:opacity-30" aria-label="Starija snimka">‹</button>
                            <div class="text-center leading-tight">
                                <div class="font-semibold text-gray-800" id="ndviDatum">{{ $odabrana->datum->format('d.m.Y.') }}</div>
                                <div class="text-xs text-gray-500"><span id="ndviRedni">{{ $niz->search(fn ($m) => $m->is($odabrana)) + 1 }}</span> / {{ $niz->count() }} snimki</div>
                            </div>
                            <button type="button" id="ndviNaprijed" class="shrink-0 w-10 h-10 rounded-full border border-gray-300 text-lg text-gray-700 hover:border-green-600 disabled:opacity-30" aria-label="Novija snimka">›</button>
                        </div>
                        <div class="flex h-2 rounded overflow-hidden gap-px mb-1" aria-hidden="true">
                            @foreach($niz as $s)
                                <span class="flex-1" style="background: {{ \App\Support\Copernicus::boja($s->srednji) }}"></span>
                            @endforeach
                        </div>
                        <input type="range" id="ndviKliznik" min="0" max="{{ max(0, $niz->count() - 1) }}" step="1"
                               value="{{ $niz->search(fn ($m) => $m->is($odabrana)) }}" class="w-full h-8 accent-green-700" aria-label="Datum snimke">
                        <div class="flex justify-between text-xs text-gray-500">
                            <span>{{ $niz->first()->datum->format('d.m.Y.') }}</span>
                            <span>{{ $niz->last()->datum->format('d.m.Y.') }}</span>
                        </div>
                    </div>
                    <div class="px-5 pb-4 text-xs text-gray-600 flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span>Ljestvica:</span>
                        <span class="inline-block w-40 h-3 rounded" style="background: linear-gradient(90deg, #c49a6c, #ecd27a, #c9df6a, #8cc84b, #4fa83d, #1f7a2e, #0b4f1d)"></span>
                        <span>golo tlo → bujna vegetacija</span>
                        <span class="inline-flex items-center gap-1"><span class="inline-block w-3 h-3 rounded bg-gray-300"></span>oblak ili sjena</span>
                    </div>
                </div>

                {{-- graf --}}
                <div class="bg-white shadow rounded-lg p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <h3 class="font-semibold text-gray-800">NDVI kroz {{ $godina }}.</h3>
                        <div class="text-xs text-gray-600 flex gap-4">
                            <span class="flex items-center gap-1"><span class="inline-block w-5 h-0.5 bg-green-700"></span>{{ $godina }}.</span>
                            <span class="flex items-center gap-1"><span class="inline-block w-5 border-t-2 border-dashed border-gray-400"></span>{{ $godina - 1 }}.</span>
                        </div>
                    </div>
                    {!! $graf !!}
                </div>
            @endif

            <div class="bg-green-50 border border-green-200 rounded-lg p-5 text-sm text-gray-700 space-y-2">
                <p><b>Što je NDVI?</b> Pokazatelj koliko je zelene, žive vegetacije na polju, izračunat iz snimaka satelita Sentinel-2 (program Copernicus). Ide od 0 (golo tlo) do 1 (gust, zdrav usjev).</p>
                <p>Satelit snima otprilike svakih 5 dana, a uzimaju se samo snimke na kojima parcelu ne prekrivaju oblaci. Jedna točka snimke je 10 × 10 m, pa su na malim parcelama detalji grublji.</p>
                <p>Nagli pad znači da treba otići pogledati polje: suša, bolest, štetnici ili tuča — ali i košnja, berba ili žetva, što je normalno. Kad NDVI naglo padne, AgroLog vam pošalje obavijest.</p>
            </div>
        </div>
    </div>

    @if($zadnje && $parcela->arkod_poligon)
        @php($snimkeJs = $snimke->sortBy('datum')->values()->map(fn ($m) => ['datum' => $m->datum->format('d.m.Y.'), 'dan' => $m->datum->toDateString(), 'ndvi' => \App\Support\NdviDohvat::broj($m->srednji), 'url' => route('parcela.ndvi.slika', [$parcela, $m->datum->toDateString()])]))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const el = document.getElementById('ndviKarta');
                const map = agroKarta.karta(el);
                const okvir = @json($okvir);
                const snimke = @json($snimkeJs);
                const kliznik = document.getElementById('ndviKliznik');
                const slika = L.imageOverlay(snimke[kliznik.value].url, okvir, { opacity: 0.85 }).addTo(map);
                let cekanje = null;
                const prikazi = (i, odmah) => {
                    const s = snimke[i];
                    document.getElementById('ndviDatum').textContent = s.datum;
                    document.getElementById('ndviNaslovDatum').textContent = s.datum;
                    document.getElementById('ndviNaslovBroj').textContent = s.ndvi;
                    document.getElementById('ndviRedni').textContent = i + 1;
                    document.getElementById('ndviNazad').disabled = i === 0;
                    document.getElementById('ndviNaprijed').disabled = i === snimke.length - 1;
                    // snimka se mijenja tek kad se kliznik smiri, da se ne dohvaća svaka preskočena
                    clearTimeout(cekanje);
                    cekanje = setTimeout(() => {
                        slika.setUrl(s.url);
                        const url = new URL(location.href);
                        url.searchParams.set('datum', s.dan);
                        history.replaceState(null, '', url);
                    }, odmah ? 0 : 250);
                };
                kliznik.addEventListener('input', () => prikazi(+kliznik.value, false));
                const korak = (d) => {
                    const i = Math.min(snimke.length - 1, Math.max(0, +kliznik.value + d));
                    kliznik.value = i;
                    prikazi(i, true);
                };
                document.getElementById('ndviNazad').addEventListener('click', () => korak(-1));
                document.getElementById('ndviNaprijed').addEventListener('click', () => korak(1));
                document.getElementById('ndviNazad').disabled = +kliznik.value === 0;
                document.getElementById('ndviNaprijed').disabled = +kliznik.value === snimke.length - 1;
                const obrub = L.polygon(@json($parcela->arkod_poligon), { color: '#ffffff', weight: 2, fill: false }).addTo(map);
                map.fitBounds(obrub.getBounds(), { padding: [24, 24], maxZoom: 18 });
                setTimeout(() => map.fitBounds(obrub.getBounds(), { padding: [24, 24], maxZoom: 18 }), 200);
                document.getElementById('ndviProzirnost').addEventListener('input', (e) => slika.setOpacity(e.target.value / 100));
            });
        </script>
    @endif
</x-app-layout>
