<div class="space-y-4">
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="max-w-2xl">
                <h3 class="font-semibold text-gray-900">Za koje eko sheme ste tražili potporu?</h3>
                <p class="mt-1 text-sm text-gray-600">Označite sheme iz Lista A svog Jedinstvenog zahtjeva. AgroLog za svaku pokaže obveze, provjeri što može iz vaše evidencije i vodi popis dokumenata koje Agenciji treba dostaviti <b>do 31.12.{{ $godina }}.</b> Koliko donose zajedno s ostalim potporama vidite u <a href="{{ route('potpore', ['godina' => $godina]) }}" class="font-semibold text-green-700 underline">Procjeni potpora</a>.</p>
            </div>
            <div class="flex items-center gap-2 print:hidden">
                <select wire:model.live="godina" class="form-input py-1.5 pr-8 text-sm w-auto" aria-label="Godina zahtjeva">
                    @foreach($godine as $g)<option value="{{ $g }}">{{ $g }}.</option>@endforeach
                </select>
                <button type="button" onclick="window.print()" class="btn-xs-green">Ispis / PDF</button>
            </div>
        </div>
        <div class="mt-4 grid gap-2 sm:grid-cols-2 print:hidden">
            @foreach($sheme as $sifra => $s)
                <label wire:key="izbor-{{ $sifra }}-{{ $godina }}" @class(['flex cursor-pointer items-start gap-3 rounded-lg border px-3 py-2 text-sm', 'border-green-400 bg-green-50' => $odabrane->has($sifra), 'border-gray-200 hover:bg-gray-50' => ! $odabrane->has($sifra)])>
                    <input type="checkbox" wire:click="prebaci('{{ $sifra }}')" @checked($odabrane->has($sifra)) class="mt-0.5 rounded border-gray-300 text-green-700">
                    <span><b class="font-mono text-gray-500">{{ $sifra }}.</b> {{ $s['naziv'] }}</span>
                </label>
            @endforeach
        </div>
    </div>

    @forelse($odabrane as $sifra => $odabrana)
        @php $s = $sheme[$sifra]; $dok = $odabrana->dokumenti ?? []; @endphp
        <div class="rounded-xl bg-white p-5 shadow-sm break-inside-avoid" wire:key="shema-{{ $sifra }}-{{ $godina }}">
            <h3 class="text-lg font-semibold text-gray-900"><span class="font-mono text-green-700">{{ $sifra }}.</span> {{ $s['naziv'] }}</h3>

            @if($provjere[$sifra] ?? [])
                <ul class="mt-3 space-y-1.5 text-sm">
                    @foreach($provjere[$sifra] as [$vrsta, $tekst])
                        <li @class(['flex gap-2 rounded-md px-3 py-2', 'bg-green-50 text-green-900' => $vrsta === 'ok', 'bg-amber-50 text-amber-900' => $vrsta === 'upozorenje', 'bg-blue-50 text-blue-900' => $vrsta === 'info'])>
                            <span aria-hidden="true">{{ ['ok' => '✓', 'upozorenje' => '⚠', 'info' => 'ℹ'][$vrsta] }}</span><span>{{ $tekst }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Obveze (iz Lista A zahtjeva)</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-gray-700">
                        @foreach($s['obveze'] as $o)<li>{{ $o }}</li>@endforeach
                    </ul>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Dostaviti Agenciji do 31.12.{{ $godina }}.</p>
                    @if($s['dokumenti'])
                        <ul class="mt-2 space-y-1.5 text-sm">
                            @foreach($s['dokumenti'] as $kljuc => $naziv)
                                <li><label class="flex cursor-pointer items-start gap-2">
                                    <input type="checkbox" wire:click="dokument('{{ $sifra }}', '{{ $kljuc }}')" @checked(in_array($kljuc, $dok, true)) class="mt-0.5 rounded border-gray-300 text-green-700">
                                    <span @class(['text-gray-400 line-through' => in_array($kljuc, $dok, true), 'text-gray-700' => ! in_array($kljuc, $dok, true)])>{{ $naziv }}</span>
                                </label></li>
                            @endforeach
                        </ul>
                        <p class="mt-2 text-xs text-gray-400">Pripremljeno {{ count(array_intersect($dok, array_keys($s['dokumenti']))) }} od {{ count($s['dokumenti']) }}.</p>
                    @else
                        <p class="mt-2 text-sm text-gray-500">Za ovu shemu obrazac ne traži posebne dokumente, ali Agencija može provjeriti provedbu na terenu ili putem AgroGTF fotografija.</p>
                    @endif
                    @if(in_array($sifra, ['31.04', '31.05', '31.08'], true))
                        <a href="{{ route('gnojidba') }}" class="mt-3 inline-block text-sm text-green-700 underline print:hidden">Gnojidba →</a>
                    @elseif($sifra === '31.06')
                        <a href="{{ route('radovi') }}" class="mt-3 inline-block text-sm text-green-700 underline print:hidden">Ostali radovi →</a>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <p class="rounded-xl border border-dashed border-gray-300 bg-white px-5 py-6 text-center text-sm text-gray-500">Označite barem jednu eko shemu iznad.</p>
    @endforelse

    <p class="text-xs text-gray-400">Obveze su prepisane iz obrasca Jedinstvenog zahtjeva za 2026. (List A, Izjava o provođenju aktivnosti za Eko sheme). Provjere iz evidencije su pomoć; mjerodavni su Pravilnik i upute Agencije.</p>
    @include('partials.napomena', ['klasa' => 'rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900'])
</div>
