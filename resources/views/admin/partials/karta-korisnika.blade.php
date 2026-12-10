{{-- Karta korisnikovih parcela, obojana po aktivnoj kulturi (admin, samo pregled) --}}
@php
    $aktivne = $parcele->whereNull('arhivirana_at')->values();
    $popisKultura = $aktivne->map(fn ($p) => $p->kulture->whereNull('zavrsena_at')->pluck('naziv')->map(fn ($n) => trim($n))->filter()->unique()->values());
    // najveće površine dobiju vlastitu boju, ostatak je "ostalo"
    $hektari = [];
    foreach ($aktivne as $i => $p) {
        $hektari[$popisKultura[$i][0] ?? ''] = ($hektari[$popisKultura[$i][0] ?? ''] ?? 0) + (float) $p->povrsina_ha;
    }
    $bezKulture = $hektari[''] ?? null;
    unset($hektari['']);
    arsort($hektari);
    $palete = ['#facc15', '#38bdf8', '#f472b6', '#a3e635', '#fb923c', '#c4b5fd', '#2dd4bf'];
    $boje = [];
    foreach (array_keys($hektari) as $i => $n) {
        $boje[$n] = $palete[$i] ?? '#ffffff';
    }
    $zaKartu = $aktivne->map(fn ($p, $i) => [
        'arkod'   => $p->rucno_ucrtana ? \App\Models\Parcela::oznaka($p->arkod_broj, true) : 'ARKOD ' . $p->arkod_broj,
        'naziv'   => $p->rucno_ucrtana ? null : $p->naziv,
        'poligon' => $p->arkod_poligon,
        'ha'      => $ha($p->povrsina_ha),
        'kulture' => $popisKultura[$i]->join(', '),
        'boja'    => $boje[$popisKultura[$i][0] ?? ''] ?? '#9ca3af',
        'url'     => $p->rucno_ucrtana ? null : route('parcela.arkod', $p),
    ])->values();
@endphp
<div class="bg-white shadow-sm rounded-xl p-4 flex-1 flex flex-col">
    @if($aktivne->isEmpty())
        <p class="m-auto py-10 text-sm text-gray-500">Korisnik još nema parcela za prikaz na karti.</p>
    @else
        @include('partials.karta')
        <div class="relative z-0 flex-1 min-h-[22rem]">
            <div id="karta-korisnika" class="absolute inset-0 rounded-lg ring-1 ring-gray-200 bg-gray-100"></div>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-600">
            @foreach($hektari as $n => $h)
                <span class="inline-flex items-center gap-1.5"><span class="inline-block w-3 h-3 rounded-sm ring-1 ring-black/20" style="background: {{ $boje[$n] }}"></span>{{ $n }} · {{ $ha($h) }}</span>
            @endforeach
            @if($bezKulture !== null)
                <span class="inline-flex items-center gap-1.5"><span class="inline-block w-3 h-3 rounded-sm ring-1 ring-black/20" style="background: #9ca3af"></span>bez kulture · {{ $ha($bezKulture) }}</span>
            @endif
            <span id="karta-korisnika-status" class="ml-auto text-gray-400" aria-live="polite"></span>
        </div>
        <script>
            (function () {
                var parcele = @js($zaKartu), status = document.getElementById('karta-korisnika-status');
                var map = agroKarta.karta(document.getElementById('karta-korisnika'), { scrollWheelZoom: 'center' });
                map.setView([45.1, 16.4], 7);
                var sloj = L.featureGroup().addTo(map);
                function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
                function crtaj(p) {
                    L.polygon(p.poligon, { color: p.boja, weight: 2.5, fillColor: p.boja, fillOpacity: 0.4 })
                        .bindTooltip(esc(p.kulture || p.naziv || p.arkod) + (p.kulture ? '<span class="agro-oznaka-arkod">' + esc(p.naziv || p.arkod) + '</span>' : ''), { permanent: parcele.length <= 25, direction: 'center', className: 'agro-oznaka' })
                        .bindPopup('<b>' + esc(p.arkod) + '</b>' + (p.naziv ? ' · ' + esc(p.naziv) : '') + '<br>' + esc(p.ha) + '<br>' + (esc(p.kulture) || 'bez aktivnih kultura'))
                        .addTo(sloj);
                }
                function prilagodi() { if (sloj.getLayers().length) map.fitBounds(sloj.getBounds(), { padding: [40, 40], maxZoom: 16 }); }
                parcele.forEach(function (p) { if (p.poligon) crtaj(p); });
                prilagodi();
                setTimeout(function () { map.invalidateSize(); prilagodi(); }, 250);

                // oblik koji još nije spremljen traži se u ARKOD-u
                var bez = parcele.filter(function (p) { return !p.poligon; });
                if (!bez.length) return;
                status.textContent = 'Tražim u ARKOD-u: ' + bez.length;
                Promise.all(bez.map(function (p) {
                    if (!p.url) return 0;
                    return fetch(p.url, { headers: { Accept: 'application/json' } }).then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; })
                        .then(function (d) { if (!d || !d.poligon) return 0; p.poligon = d.poligon; crtaj(p); return 1; });
                })).then(function (r) {
                    var nema = r.filter(function (x) { return !x; }).length;
                    status.textContent = nema ? 'Nije na karti: ' + nema : '';
                    prilagodi();
                });
            })();
        </script>
    @endif
</div>
