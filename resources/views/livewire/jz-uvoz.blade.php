<div class="mb-4" id="uvoz-jz">
    @if(session('jz-uvoz'))
        <div class="mb-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">✓ {{ session('jz-uvoz') }}</div>
    @endif

    @unless($otvoren)
        <button type="button" wire:click="otvori"
                class="flex w-full items-center gap-3 rounded-xl border border-dashed border-green-400 bg-green-50/60 px-4 py-3 text-left hover:bg-green-50">
            <span class="text-2xl" aria-hidden="true">📄</span>
            <span class="text-sm text-gray-600"><b class="block text-gray-900">Uvezi parcele iz Jedinstvenog zahtjeva (PDF)</b>Učitajte PDF iz AGRONET-a i sve ARKOD parcele dodat će se odjednom, bez prepisivanja.</span>
        </button>
    @else
        <div class="rounded-xl border border-green-300 bg-white p-4 shadow-sm">
            <div class="mb-3 flex items-start justify-between gap-3">
                <div>
                    <h3 class="font-semibold text-gray-900">Uvoz parcela iz Jedinstvenog zahtjeva</h3>
                    <p class="text-xs text-gray-500">AGRONET → Izravna plaćanja i IAKS mjere → zahtjev → <b>Ažuriraj</b> → <b>Predispis zahtjeva → Preuzmi dokument</b>. U AGRONET-u ništa ne mijenjajte i ne podnosite.</p>
                </div>
                <button type="button" wire:click="zatvori" class="text-gray-400 hover:text-gray-600" aria-label="Zatvori">✕</button>
            </div>

            @if($cita)
                <div wire:poll.2s="provjeri" class="flex items-center gap-3 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800">
                    <svg class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 00-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                    Čitam zahtjev… obično traje do jedne minute. Možete ostati na stranici.
                </div>
            @elseif(! $pregled)
                <label class="block">
                    <span class="sr-only">PDF Jedinstvenog zahtjeva</span>
                    <input type="file" wire:model="pdf" accept="application/pdf,.pdf"
                           class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-green-700 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-green-800">
                </label>
                <p wire:loading wire:target="pdf" class="mt-2 text-sm text-gray-500">Čitam zahtjev…</p>
                @error('pdf')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                @if($greska)<p class="mt-2 text-sm text-red-600">{{ $greska }}</p>@endif
                <p class="mt-2 text-[11px] text-gray-400">PDF se odmah briše nakon čitanja; spremaju se samo ARKOD broj, naziv i površina parcela.</p>
                @include('partials.napomena', ['klasa' => 'mt-2 text-[11px] text-gray-400'])
            @else
                @php
                    $nove = collect($pregled)->where('stanje', 'nova')->count();
                    $oznake = ['nova' => ['nova', 'bg-green-100 text-green-800'], 'postoji' => ['već imate', 'bg-gray-100 text-gray-600'], 'arhiva' => ['u arhivi', 'bg-amber-100 text-amber-800']];
                @endphp
                <p class="mb-3 text-sm text-gray-700">
                    Pronađeno <b>{{ count($pregled) }}</b> parcela{{ $godina ? ' u zahtjevu za ' . $godina . '.' : '' }},
                    od toga <b>{{ $nove }}</b> novih · ukupno {{ number_format(collect($pregled)->sum('povrsina_ha'), 2, ',', '.') }} ha.
                </p>
                <div class="max-h-96 overflow-y-auto rounded-lg border border-gray-200">
                    <table class="w-full text-sm">
                        <thead class="sticky top-0 bg-gray-50 text-xs text-gray-500">
                            <tr><th class="w-8 px-2 py-2"></th><th class="px-2 py-2 text-left">ARKOD</th><th class="px-2 py-2 text-left">Naziv</th><th class="px-2 py-2 text-left hidden sm:table-cell">Uporaba</th><th class="px-2 py-2 text-right">ha</th><th class="px-2 py-2"></th></tr>
                        </thead>
                        <tbody>
                            @foreach($pregled as $p)
                                <tr class="border-t border-gray-100" wire:key="jz-{{ $p['arkod'] }}">
                                    <td class="px-2 py-1.5 text-center">
                                        @if($p['stanje'] !== 'postoji')
                                            <input type="checkbox" wire:model.live="odabrane" value="{{ $p['arkod'] }}" class="rounded border-gray-300 text-green-700" aria-label="Uvezi {{ $p['arkod'] }}">
                                        @endif
                                    </td>
                                    <td class="px-2 py-1.5 font-mono text-xs">{{ $p['arkod'] }}</td>
                                    <td class="px-2 py-1.5">{{ \App\Models\Parcela::nazivIzArkoda($p['naziv']) ?? '—' }}</td>
                                    <td class="px-2 py-1.5 text-gray-500 hidden sm:table-cell">{{ $p['uporaba'] }}</td>
                                    <td class="px-2 py-1.5 text-right tabular-nums">{{ number_format($p['povrsina_ha'], 2, ',', '.') }}</td>
                                    <td class="px-2 py-1.5 text-right"><span class="rounded px-1.5 py-0.5 text-[11px] font-medium {{ $oznake[$p['stanje']][1] }}">{{ $oznake[$p['stanje']][0] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="uvezi" wire:loading.attr="disabled" class="btn-primary">Uvezi označene ({{ count($odabrane) }})</button>
                    <button type="button" wire:click="zatvori" class="text-sm text-gray-500 underline hover:text-gray-700">Odustani</button>
                    <span class="text-xs text-gray-400">Kulture dodajete nakon uvoza; oblik parcele povlači se s ARKOD-a.</span>
                </div>
            @endif
        </div>
    @endunless
</div>
