<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    @unless($pdf)
        @include('partials.favicon')
    @endunless
    <title>Priprema za Jedinstveni zahtjev {{ $godina }}.</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: #111; font-size: 12px; background: #f3f4f6; }
        .list { background: #fff; max-width: 297mm; margin: 16px auto; padding: 10mm; box-shadow: 0 1px 4px rgba(0,0,0,.1); }
        .zaglavlje { width: 100%; border-collapse: collapse; border-bottom: 2px solid #111; margin-bottom: 10px; }
        .zaglavlje td { border: 0; padding: 0 0 6px; vertical-align: bottom; }
        .mala { font-size: 10px; letter-spacing: .12em; text-transform: uppercase; color: #555; font-weight: bold; }
        h1 { margin: 2px 0 0; font-size: 22px; font-weight: normal; font-family: Georgia, 'Times New Roman', serif; }
        h2 { font-size: 14px; margin: 16px 0 6px; }
        .desno { text-align: right; font-size: 13px; }
        .rok { border: 1px solid #19653a; background: #eef7f1; padding: 7px 10px; margin-bottom: 10px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        table.popis { width: 100%; border-collapse: collapse; }
        .popis th, .popis td { border: 1px solid #999; padding: 4px 6px; vertical-align: top; }
        .popis th { background: #eee; font-size: 11px; text-align: left; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .popis td.br, .popis th.br { text-align: right; white-space: nowrap; }
        .popis tr { break-inside: avoid; page-break-inside: avoid; }
        .popis thead { display: table-header-group; }
        .popis tfoot td { font-weight: bold; background: #f7f7f7; }
        .upis { min-width: 90px; }
        .nap { font-size: 10.5px; margin: 0 0 2px; }
        .upozorenje { color: #a3261b; }
        .mogucnost { color: #19653a; }
        .info { color: #555; }
        .siva { color: #777; }
        ul.provjere { list-style: none; padding: 0; margin: 0; }
        ul.provjere li { margin: 2px 0; }
        ul.kvacice { margin: 0; padding-left: 18px; }
        ul.kvacice li { margin: 2px 0; }
        .stupci { width: 100%; border-collapse: collapse; }
        .stupci td { width: 50%; vertical-align: top; padding-right: 14px; border: 0; }
        .podnozje { margin-top: 12px; font-size: 10.5px; color: #555; }
        .alati { max-width: 297mm; margin: 16px auto 0; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; font-size: 13px; padding: 0 8px; }
        .alati button, .alati a { background: #19653a; color: #fff; border: 0; border-radius: 8px; padding: 8px 16px; font-size: 14px; cursor: pointer; text-decoration: none; }
        .alati a.sivo { background: #e5e7eb; color: #111; }
        .prazno { padding: 30px; text-align: center; color: #666; }
        @media print { body { background: #fff; } .list { box-shadow: none; margin: 0; padding: 0; max-width: none; } .alati { display: none; } }
        @if($pdf)
            body { background: #fff; font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; }
            h1 { font-family: 'DejaVu Serif', serif; font-size: 18px; }
            h2 { font-size: 12px; }
            .list { box-shadow: none; margin: 0; padding: 0; max-width: none; }
            .desno { font-size: 10.5px; }
            .nap { font-size: 9px; }
        @endif
    </style>
</head>
<body>
    @unless($pdf)
    <div class="alati">
        <button onclick="window.print()">🖨 Ispis / Spremi kao PDF</button>
        <a class="sivo" href="{{ route('jedinstveni-zahtjev.pdf') }}">Preuzmi PDF</a>
        <a class="sivo" href="{{ route('parcele') }}">‹ Parcele</a>
        <a class="sivo" href="{{ route('vodic', 'jedinstveni-zahtjev-2027-rok-i-priprema') }}" target="_blank" rel="noopener">Vodič: Jedinstveni zahtjev {{ $godina }}.</a>
    </div>
    @endunless

    <div class="list">
        <table class="zaglavlje">
            <tr>
                <td>
                    <div class="mala">Priprema za AGRONET · radni list</div>
                    <h1>Jedinstveni zahtjev {{ $godina }}.</h1>
                </td>
                <td class="desno">
                    <strong>{{ $user->naziv_gospodarstva ?: $user->name }}</strong><br>
                    @if($user->mipg)MIBPG {{ $user->mipg }}<br>@endif
                    {{ now()->format('d.m.Y.') }}
                </td>
            </tr>
        </table>

        <div class="rok">
            @if($rok)
                <strong>Rok za podnošenje: od {{ $rok['od'] }} do {{ $rok['do'] }}</strong>
                · izmjene i odustajanje do {{ $rok['izmjene'] }} (ako niste obaviješteni o kontroli)
                · {{ $rok['propis'] }}
            @else
                <strong>Rok za {{ $godina }}. još nije objavljen.</strong> Provjerite na stranicama Agencije za plaćanja (apprrr.hr).
            @endif
        </div>

        @if($redovi->isEmpty())
            <div class="prazno">Nemate upisanih parcela. Dodajte parcele upisom ARKOD broja na stranici Parcele & Kulture.</div>
        @else
            <table class="popis">
                <thead>
                    <tr>
                        <th style="width: 22px">#</th>
                        <th>ARKOD ID</th>
                        <th>Naziv</th>
                        <th>Vrsta uporabe</th>
                        <th class="br">ha (ARKOD)</th>
                        <th>Kultura sada (ha)</th>
                        <th class="upis">Kultura {{ $godina }}. (upišite)</th>
                        <th>Napomene</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($redovi as $i => $r)
                        <tr>
                            <td class="siva">{{ $i + 1 }}</td>
                            <td>{{ $r['arkod'] }}</td>
                            <td>{{ $r['naziv'] }}</td>
                            <td>{{ $r['vrsta'] ?: '—' }}</td>
                            <td class="br">{{ \App\Http\Controllers\JedinstveniZahtjevController::ha($r['ha']) }}</td>
                            <td>
                                @forelse($r['kulture'] as $k)
                                    {{ $k['naziv'] }} ({{ \App\Http\Controllers\JedinstveniZahtjevController::ha($k['ha']) }})@if(! $loop->last)<br>@endif
                                @empty
                                    <span class="siva">bez kulture</span>
                                @endforelse
                            </td>
                            <td class="upis">{{ $r['trajni'] ? $r['kulture']->pluck('naziv')->join(', ') : '' }}</td>
                            <td>
                                @foreach($r['napomene'] as [$vrsta, $tekst])
                                    <p class="nap {{ $vrsta }}">{{ $vrsta === 'upozorenje' ? '⚠ ' : ($vrsta === 'mogucnost' ? '→ ' : '') }}{{ $tekst }}</p>
                                @endforeach
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4">Ukupno u ARKOD-u ({{ $brojParcela }} parcela)</td>
                        <td class="br">{{ \App\Http\Controllers\JedinstveniZahtjevController::ha($ukupnoHa) }}</td>
                        <td colspan="3">Leguminoze: {{ \App\Http\Controllers\JedinstveniZahtjevController::ha($leguminozeHa) }} ha ({{ $leguminozeUdio }} %)</td>
                    </tr>
                </tfoot>
            </table>
        @endif

        <table class="stupci">
            <tr>
                <td>
                    <h2>Provjere</h2>
                    <ul class="provjere">
                        @foreach($provjere as $p)
                            <li class="{{ $p['ok'] ? 'mogucnost' : 'upozorenje' }}">{{ $p['ok'] ? '✓' : '⚠' }} {{ $p['tekst'] }}</li>
                        @endforeach
                    </ul>

                    <h2>Kako se predaje</h2>
                    <ul class="kvacice">
                        <li>Zahtjev se popunjava u AGRONET-u (apprrr.hr), korisničkim imenom i zaporkom Agencije ili preko NIAS-a (e-Građani).</li>
                        <li>U listove B i B1 upisuju se sve parcele koje obrađujete, za svaku ARKOD parcelu kultura i površina. Stupac „Kultura {{ $godina }}.” je za to.</li>
                        <li>List A se ispiše, potpiše i preda podružnici Agencije osobno ili preporučeno, osim kad se zahtjev potpisuje elektronički preko NIAS-a.</li>
                        <li>Pomoć: podružnica Agencije za plaćanja, Savjetodavna služba Ministarstva ili HAPIH.</li>
                    </ul>
                </td>
                <td>
                    <h2>Prije podnošenja</h2>
                    <ul class="kvacice">
                        <li>Upis u Upisnik poljoprivrednika / OPG-ova je aktivan i podaci su točni.</li>
                        <li>Nove i promijenjene parcele (zakup, kupnja, nova vrsta uporabe) upisane su u ARKOD prije zahtjeva.</li>
                        <li>Površine morate imati na raspolaganju od podnošenja do 01.10. godine zahtjeva.</li>
                        <li>Za stoku: životinje upisane u JRDŽ, premještanja prijavljena u roku od 7 dana.</li>
                        <li>Mladi poljoprivrednik (18–40 godina): dokaz o obrazovanju.</li>
                        <li>Soja i konoplja: račun i certifikat za sjeme do 31.12. godine zahtjeva.</li>
                        <li>Tijekom godine pratite semafor monitoringa u AGRONET-u i na traženje pošaljite geotagiranu fotografiju (AgroTP).</li>
                        <li>Evidencije prskanja i gnojidbe vodite uredno, mogu se tražiti na kontroli.</li>
                    </ul>
                </td>
            </tr>
        </table>

        <p class="podnozje">
            Površina je službena ARKOD površina (ako je nema, površina upisana u AgroLogu). Završene kulture nisu u popisu.
            Oznake „→” su samo podsjetnik na intervencije koje bi mogle doći u obzir; uvjete i iznose provjerite u pravilniku i uputama Agencije.
            AgroLog nije povezan s Agencijom za plaćanja i ne podnosi zahtjev umjesto vas. Izrađeno u AgroLogu, agro-log.app.
        </p>
        @include('partials.napomena', ['klasa' => 'podnozje'])
    </div>
</body>
</html>
