<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} – AgroLog</title>
    <meta name="description" content="{{ $description }}">
    <meta name="robots" content="{{ $robots ?? 'index, follow' }}">
    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    @include('partials.favicon')
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $title }} – AgroLog">
    <meta property="og:description" content="{{ $description }}">
    @php
        // slika za dijeljenje: zadana na stranici (proizvod, gospodarstvo), inače izrađena za vodič / novost / alat, inače fotografija s naslovne
        $ruta = request()->route();
        $ogVrsta = ['vodic' => 'vodic', 'novost' => 'novost', 'alat' => 'alat'][$ruta?->getName()] ?? null;
        $ogSlika = $ogImage ?? null;
        $ogVelicina = null;
        if (! $ogSlika && $ogVrsta && \App\Support\OgSlika::sadrzaj($ogVrsta, (string) $ruta->parameter('slug'))) {
            $ogSlika = route('og', [$ogVrsta, $ruta->parameter('slug')]);
            $ogVelicina = [\App\Support\OgSlika::SIRINA, \App\Support\OgSlika::VISINA];
        }
        if (! $ogSlika) {
            $ogSlika = asset('images/naslovna/hero-polje.jpg');
        }
    @endphp
    <meta property="og:image" content="{{ $ogSlika }}">
    @if($ogVelicina)
    <meta property="og:image:width" content="{{ $ogVelicina[0] }}">
    <meta property="og:image:height" content="{{ $ogVelicina[1] }}">
    @endif
    <meta property="og:image:alt" content="{{ $title }}">
    <meta property="og:site_name" content="AgroLog">
    <meta property="og:locale" content="hr_HR">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="google-adsense-account" content="ca-pub-3054841074530422">
    @if ($ads ?? false)
        {{-- Oglasi samo na sadržajnim stranicama (alati, vodiči) i tek uz privolu za kolačiće (partials/cookie-consent) --}}
        <script>
            window.agroOglasi = function () {
                if (window.agroOglasiUcitani) return;
                window.agroOglasiUcitani = true;
                var s = document.createElement('script');
                s.async = true; s.crossOrigin = 'anonymous';
                s.src = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-3054841074530422';
                document.head.appendChild(s);
            };
            try { if (localStorage.getItem('cookie_consent') === 'accepted') window.agroOglasi(); } catch (e) {}
        </script>
    @endif
    @isset($jsonLd)
        <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endisset
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .prose-agro { color: #374151; font-size: 1.05rem; line-height: 1.75; }
        .prose-agro h2 { font-size: 1.45rem; font-weight: 700; color: #111827; margin: 2.2rem 0 .8rem; }
        .prose-agro h3 { font-size: 1.15rem; font-weight: 700; color: #19653a; margin: 1.6rem 0 .5rem; }
        .prose-agro p { margin-bottom: 1rem; }
        .prose-agro ul, .prose-agro ol { margin: 0 0 1rem 1.4rem; }
        .prose-agro ul { list-style: disc; }
        .prose-agro ol { list-style: decimal; }
        .prose-agro li { margin-bottom: .4rem; }
        .prose-agro a { color: #19653a; font-weight: 600; text-decoration: underline; }
        .prose-agro strong { color: #111827; }
        .tbl { width: 100%; border-collapse: collapse; margin: .5rem 0 1.25rem; font-size: .97rem; }
        .tbl th, .tbl td { text-align: left; padding: .6rem .75rem; border-bottom: 1px solid #e5e7eb; }
        .tbl th { background: #f3f8ed; color: #0d4f34; font-weight: 700; }
        .tbl td.num, .tbl th.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        /* mobitel: svaki red tablice je kartica (naslovi stupaca u data-label, postavlja ih skripta na dnu) */
        @media (max-width: 640px) {
            .tbl.tbl-kartice, .tbl.tbl-kartice tbody, .tbl.tbl-kartice tr, .tbl.tbl-kartice td { display: block; width: 100%; }
            .tbl.tbl-kartice thead, .tbl.tbl-kartice tr.tbl-zaglavlje { display: none; }
            .tbl.tbl-kartice tr { border: 1px solid #e5e7eb; border-radius: .75rem; margin-bottom: .75rem; overflow: hidden; background: #fff; }
            .tbl.tbl-kartice td { border-bottom: 1px solid #f1f5f2; padding: .5rem .85rem; text-align: left !important; white-space: normal !important; }
            .tbl.tbl-kartice td:last-child { border-bottom: 0; }
            .tbl.tbl-kartice td:first-child { background: #f3f8ed; color: #0d4f34; font-weight: 700; }
            .tbl.tbl-kartice td[data-label]:not(:first-child) { display: flex; gap: .75rem; }
            .tbl.tbl-kartice td[data-label]:not(:first-child)::before { content: attr(data-label); flex: 0 0 38%; font-size: .82rem; font-weight: 600; color: #6b7280; }
        }
        .box-note { background: #f3f8ed; border-left: 4px solid #2b7d3b; border-radius: .75rem; padding: 1rem 1.25rem; margin: 1.25rem 0; color: #033b2c; }
        .box-warn { background: #fffbeb; border-left: 4px solid #f59e0b; border-radius: .75rem; padding: 1rem 1.25rem; margin: 1.25rem 0; color: #78350f; }
        .fld label { display: block; font-size: .85rem; font-weight: 600; color: #4b5563; margin-bottom: .35rem; }
        .fld input, .fld select { width: 100%; border: 1.5px solid #d1d5db; border-radius: .6rem; padding: .65rem .8rem; font-size: 1rem; background: #fff; }
        .fld input:focus, .fld select:focus { outline: none; border-color: #2b7d3b; box-shadow: 0 0 0 3px rgba(22,163,74,.15); }
        .fld .hint { font-size: .8rem; color: #6b7280; margin-top: .3rem; }
        .result { background: #f3f8ed; border-radius: 1rem; padding: 1.25rem 1.5rem; margin-top: 1.25rem; }
        .result .big { font-size: 1.9rem; font-weight: 800; color: #19653a; }
        .result .lbl { font-size: .85rem; color: #0d4f34; font-weight: 600; }
        @media print { header, footer, .no-print { display: none !important; } }
    </style>
</head>
<body class="font-sans antialiased text-gray-800 bg-white">

    @include('partials.nav', ['active' => $active ?? ''])

    <main class="max-w-4xl mx-auto px-6 py-12">
        @if(! empty($oglasMjesto))
            @include('partials.oglas', ['mjesto' => $oglasMjesto, 'klasa' => 'mb-8'])
        @endif
        @yield('content')

        @unless($bezDijeljenja ?? false)
        <div class="no-print mt-12 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-gray-200 bg-gray-50 px-6 py-5">
            <div>
                <div class="font-bold text-gray-900">Korisno? Podijelite s drugima</div>
                <div class="text-sm text-gray-500">Pošaljite link kolegi, susjedu ili u grupu poljoprivrednika.</div>
            </div>
            @include('partials.podijeli', ['naslov' => $title, 'tekst' => $description, 'traka' => true])
        </div>
        @endunless
    </main>

    @include('partials.footer')
    <script>
        // tablice .tbl: naslove stupaca prepiši u data-label ćelija, da se na mobitelu red prikaže kao kartica
        document.querySelectorAll('table.tbl').forEach(function (t) {
            var zag = t.querySelector('thead tr') || t.querySelector('tr');
            if (!zag || zag.querySelector('td')) return;   // nema retka samo s naslovima
            var naslovi = Array.from(zag.children).map(function (c) { return c.textContent.trim(); });
            if (naslovi.length < 2) return;
            if (!zag.parentElement.matches('thead')) zag.classList.add('tbl-zaglavlje');
            t.querySelectorAll('tr').forEach(function (r) {
                if (r === zag) return;
                Array.from(r.children).forEach(function (c, i) { if (naslovi[i]) c.setAttribute('data-label', naslovi[i]); });
            });
            t.classList.add('tbl-kartice');
        });
    </script>
    @stack('scripts')
    @include('partials.puls')
</body>
</html>
