<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @unless($pdf)
        @include('partials.favicon')
    @endunless
    <title>Parcele{{ $kultura !== '' ? ' – ' . $kultura : '' }} {{ now()->format('d.m.Y.') }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: #111; font-size: 12px; background: #f3f4f6; }
        .list { background: #fff; max-width: 210mm; margin: 16px auto; padding: 12mm; box-shadow: 0 1px 4px rgba(0,0,0,.1); }
        .zaglavlje { width: 100%; border-collapse: collapse; border-bottom: 2px solid #111; margin-bottom: 10px; }
        .zaglavlje td { border: 0; padding: 0 0 6px; vertical-align: bottom; }
        .mala { font-size: 10px; letter-spacing: .12em; text-transform: uppercase; color: #555; font-weight: bold; }
        h1 { margin: 2px 0 0; font-size: 22px; font-weight: normal; font-family: Georgia, 'Times New Roman', serif; }
        .desno { text-align: right; font-size: 13px; }
        table.popis { width: 100%; border-collapse: collapse; }
        .popis th, .popis td { border: 1px solid #999; padding: 5px 7px; vertical-align: top; }
        .popis th { background: #eee; font-size: 11px; text-align: left; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .popis td.br, .popis th.br { text-align: right; white-space: nowrap; }
        .popis tr { break-inside: avoid; }
        .popis thead { display: table-header-group; }
        .popis tfoot td { font-weight: bold; background: #f7f7f7; }
        .siva { color: #777; }
        .podnozje { margin-top: 10px; font-size: 11px; color: #555; }
        .alati { max-width: 210mm; margin: 16px auto 0; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; font-size: 13px; padding: 0 8px; }
        .alati button, .alati a { background: #19653a; color: #fff; border: 0; border-radius: 8px; padding: 8px 16px; font-size: 14px; cursor: pointer; text-decoration: none; }
        .alati a.sivo { background: #e5e7eb; color: #111; }
        .prazno { padding: 30px; text-align: center; color: #666; }
        @media print { body { background: #fff; } .list { box-shadow: none; margin: 0; padding: 0; max-width: none; } .alati { display: none; } }
        @if($pdf)
            body { background: #fff; font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; }
            h1 { font-family: 'DejaVu Serif', serif; font-size: 18px; }
            .list { box-shadow: none; margin: 0; padding: 0; max-width: none; }
            .desno { font-size: 11px; }
        @endif
    </style>
</head>
<body>
    @unless($pdf)
    <div class="alati">
        <button onclick="window.print()">🖨 Ispis / Spremi kao PDF</button>
        <a class="sivo" href="{{ route('parcele.pdf', array_filter(['kultura' => $kultura])) }}">Preuzmi PDF</a>
        <a class="sivo" href="{{ route('parcele', array_filter(['kultura' => $kultura])) }}">‹ Natrag</a>
    </div>
    @endunless

    <div class="list">
        <table class="zaglavlje">
            <tr>
                <td>
                    <div class="mala">Popis parcela</div>
                    <h1>{{ $kultura !== '' ? $kultura : 'Parcele i kulture' }}</h1>
                </td>
                <td class="desno">
                    <strong>{{ $user->naziv_gospodarstva ?: $user->name }}</strong><br>
                    @if($user->mipg)MIPG {{ $user->mipg }}<br>@endif
                    {{ now()->format('d.m.Y.') }}
                </td>
            </tr>
        </table>

        @if($redovi->isEmpty())
            <div class="prazno">{{ $kultura !== '' ? 'Nema parcela s kulturom „' . $kultura . '”.' : 'Nema upisanih parcela.' }}</div>
        @else
            <table class="popis">
                <thead>
                    <tr><th style="width: 28px">#</th><th>ARKOD broj</th><th>Kultura</th><th class="br">Površina (ha)</th></tr>
                </thead>
                <tbody>
                    @foreach($redovi as $i => $r)
                        <tr>
                            <td class="siva">{{ $i + 1 }}</td>
                            <td>{{ $r['arkod'] }}</td>
                            <td>{!! $r['kultura'] !== '' ? e($r['kultura']) : '<span class="siva">bez kulture</span>' !!}</td>
                            <td class="br">{{ number_format($r['ha'], 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr><td colspan="3">Ukupno ({{ $redovi->count() }})</td><td class="br">{{ number_format($redovi->sum('ha'), 2, ',', '.') }}</td></tr>
                </tfoot>
            </table>
        @endif
        <p class="podnozje">Površina je posađena površina kulture (ako nije upisana, površina parcele). Završene kulture nisu u popisu. Izrađeno u AgroLogu, agro-log.app.</p>
    </div>
</body>
</html>
