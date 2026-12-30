@php
    $eur = fn ($v) => number_format((float) $v, 0, ',', '.') . ' €';
    $ha = fn ($v) => \App\Support\Potpore::broj((float) $v);
    $u = $podaci['ulaz'];
    $skupine = ['izravna' => 'Izravna plaćanja', 'eko' => 'Eko sheme', 'vezana' => 'Proizvodno vezana potpora', 'anc' => 'Područja s ograničenjima'];
    $vezaneNazivi = ['povrce' => 'Povrće (32.05)', 'voce' => 'Voće (32.06)', 'repa' => 'Šećerna repa (32.07)', 'proteinske' => 'Krmno proteinski (32.08)', 'ne' => 'Bez vezane potpore'];
@endphp
<div class="space-y-4">
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="max-w-2xl">
                <h3 class="font-semibold text-gray-900">Okvirne potpore iz Jedinstvenog zahtjeva za {{ $godina }}.</h3>
                <p class="mt-1 text-sm text-gray-600">Izračun iz vaših parcela i kultura za {{ $godina }}., eko shema i upisanih grla, po planiranim iznosima iz pravilnika za {{ \App\Support\Potpore::GODINA }}. ({{ \App\Support\Potpore::IZVOR }}). Konačne iznose utvrđuje Agencija nakon obrade svih zahtjeva.</p>
            </div>
            <select wire:model.live="godina" class="form-input py-1.5 pr-8 text-sm w-auto" aria-label="Godina zahtjeva">
                @foreach($godine as $g)<option value="{{ $g }}">{{ $g }}.</option>@endforeach
            </select>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="col-span-2 rounded-lg bg-green-50 px-4 py-3">
                <div class="text-xs uppercase tracking-wide text-green-800">Ukupno okvirno</div>
                <div class="mt-1 text-3xl font-bold text-green-900">{{ $eur($rez['ukupno']) }}</div>
                <div class="text-xs text-green-800">raspon {{ $eur($rez['od']) }} – {{ $eur($rez['do']) }}, ovisno o broju zahtjeva</div>
            </div>
            <div class="rounded-lg bg-gray-50 px-4 py-3">
                <div class="text-xs uppercase tracking-wide text-gray-500">Površina</div>
                <div class="mt-1 text-2xl font-bold text-gray-900">{{ $ha($rez['ha']) }} <span class="text-sm font-medium text-gray-500">ha</span></div>
                <div class="text-xs text-gray-500">oranice {{ $ha($u['oranice']) }} · trajni {{ $ha($u['trajni']) }} · travnjaci {{ $ha($u['travnjaci']) }}</div>
            </div>
            <div class="rounded-lg bg-gray-50 px-4 py-3">
                <div class="text-xs uppercase tracking-wide text-gray-500">Po hektaru</div>
                <div class="mt-1 text-2xl font-bold text-gray-900">{{ $rez['po_ha'] !== null ? $eur($rez['po_ha']) : '—' }}</div>
                <div class="text-xs text-gray-500">prosječno</div>
            </div>
        </div>

        @foreach($rez['napomene'] as $nap)
            <p class="mt-3 rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-900">⚠ {{ $nap }}</p>
        @endforeach

        @if($rez['redovi'])
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <tbody>
                        @foreach(collect($rez['redovi'])->groupBy('skupina') as $skupina => $redovi)
                            <tr><td colspan="3" class="pt-3 pb-1 text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $skupine[$skupina] }}</td></tr>
                            @foreach($redovi as $r)
                                <tr class="border-b border-gray-100 align-top">
                                    <td class="py-2 pr-3"><span class="font-mono text-xs text-gray-400">{{ $r['kod'] }}</span> <span class="text-gray-900">{{ $r['naziv'] }}</span>
                                        <div class="text-xs text-gray-500">{{ $r['osnova'] }}</div>
                                        @if($r['napomena'])<div class="text-xs text-amber-700">{{ $r['napomena'] }}</div>@endif</td>
                                    <td class="py-2 pr-3 text-right text-xs text-gray-400 whitespace-nowrap">{{ $r['od'] != $r['do'] ? $eur($r['od']) . ' – ' . $eur($r['do']) : '' }}</td>
                                    <td class="py-2 text-right font-semibold tabular-nums whitespace-nowrap">{{ $eur($r['iznos']) }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="mt-4 text-sm text-gray-600">Za {{ $godina }}. nema kultura na parcelama. Dodajte ih u <a href="{{ route('parcele') }}" class="font-semibold text-green-700 underline">Parcelama</a> ili <a href="{{ route('novost', 'uvoz-parcela-iz-jedinstvenog-zahtjeva') }}" class="font-semibold text-green-700 underline">uvezite iz Jedinstvenog zahtjeva</a>, ili za {{ $godina === $godine[1] ? $godine[0] : $godine[1] }}. odaberite drugu godinu gore.</p>
        @endif
    </div>

    <form wire:submit="spremi" class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-xl bg-white p-5 shadow-sm space-y-3">
            <h3 class="font-semibold text-gray-900">Gospodarstvo</h3>
            <label class="flex items-start gap-3 text-sm">
                <input type="checkbox" wire:model="mladi" class="mt-0.5 rounded border-gray-300 text-green-700" @disabled($savjetnik)>
                <span><b>Mladi poljoprivrednik</b> (30.01): nositelj do 40 godina, prvi put postaje nositelj gospodarstva, uz kvalifikaciju; do 5 godina.</span>
            </label>
            <label class="block text-sm">
                <span class="text-gray-700">Broj prava na plaćanje <span class="text-gray-400">(prazno = jednako hektarima)</span></span>
                <input type="number" wire:model="prava" min="0" step="0.01" inputmode="decimal" class="form-input mt-1 w-36" placeholder="{{ $ha($rez['ha']) }}" @disabled($savjetnik)>
            </label>
            @error('prava')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                <label class="block text-sm">
                    <span class="text-gray-700">Područje s ograničenjima (ANC)</span>
                    <select wire:model="ancZona" class="form-input mt-1 w-full" @disabled($savjetnik)>
                        <option value="">Nije u području</option>
                        @foreach($anc as $k => $a)<option value="{{ $k }}">{{ $a['naziv'] }}</option>@endforeach
                    </select>
                </label>
                <label class="block text-sm">
                    <span class="text-gray-700">Od toga ha u području</span>
                    <input type="number" wire:model="ancHa" min="0" step="0.01" inputmode="decimal" class="form-input mt-1 w-full" placeholder="{{ $ha($rez['ha']) }}" @disabled($savjetnik)>
                </label>
            </div>
            <label class="flex items-start gap-3 text-sm">
                <input type="checkbox" wire:model="sojaZaStoku" class="mt-0.5 rounded border-gray-300 text-green-700" @disabled($savjetnik)>
                <span>Soja je za stočnu hranu (ulazi u krmno proteinske, 32.08)</span>
            </label>

            <h4 class="pt-2 text-sm font-semibold text-gray-800">Grla za vezanu potporu</h4>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                @foreach(['krave_mlijeko', 'prvotelke', 'junad', 'dojilje', 'ovce_koze'] as $k)
                    <label class="flex items-center justify-between gap-2 text-sm" wire:key="grla-{{ $k }}">
                        <span class="text-gray-700">{{ $vezana[$k]['naziv'] }} <span class="text-xs text-gray-400">{{ number_format($vezana[$k]['iznos'], 2, ',', '.') }} €</span></span>
                        <input type="number" wire:model="grla.{{ $k }}" min="0" step="1" inputmode="numeric" class="form-input w-20 py-1 text-right" placeholder="0" @disabled($savjetnik)>
                    </label>
                @endforeach
            </div>
            @unless($savjetnik)<button class="btn-xs-green py-2">Spremi</button>@endunless
        </div>

        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-gray-900">Eko sheme {{ $godina }}.</h3>
            <p class="mt-1 text-sm text-gray-600">Označene sheme su iste kao na stranici <a href="{{ route('eko-sheme', ['godina' => $godina]) }}" class="text-green-700 underline">Eko sheme</a>, s obvezama i dokumentima. Površinu upišite ako shemu ne provodite na cijeloj prihvatljivoj površini.</p>
            <div class="mt-3 space-y-2">
                @foreach($eko as $kod => $e)
                    @php $on = array_key_exists($kod, $u['eko']); @endphp
                    <div wire:key="eko-{{ $kod }}-{{ $godina }}" @class(['rounded-lg border px-3 py-2 text-sm', 'border-green-400 bg-green-50' => $on, 'border-gray-200' => ! $on])>
                        <div class="flex items-start justify-between gap-2">
                            <label class="flex cursor-pointer items-start gap-2">
                                <input type="checkbox" wire:click="prebaciEko('{{ $kod }}')" @checked($on) class="mt-0.5 rounded border-gray-300 text-green-700" @disabled($savjetnik)>
                                <span><b class="font-mono text-gray-500">{{ $kod }}</b> {{ $e['naziv'] }} <span class="text-xs text-gray-500">{{ number_format($e['iznos'], 0, ',', '.') }} €/ha</span></span>
                            </label>
                            @if($on)
                                <input type="number" wire:model="ekoHa.{{ $kod }}" min="0" step="0.01" inputmode="decimal" class="form-input w-24 py-1 text-right" placeholder="{{ $ha($u['eko'][$kod]) }} ha" aria-label="Površina za {{ $kod }}" @disabled($savjetnik)>
                            @endif
                        </div>
                        @if($on && $kod === '31.03')<label class="mt-1 flex items-center gap-2 pl-6 text-xs"><input type="checkbox" wire:model="eca" class="rounded border-gray-300 text-green-700" @disabled($savjetnik)> najmanje 10 % ekološki značajnih površina na oranicama (160 €/ha)</label>@endif
                        @if($on && $kod === '31.04')<label class="mt-1 flex items-center gap-2 pl-6 text-xs"><input type="checkbox" wire:model="ranjivo" class="rounded border-gray-300 text-green-700" @disabled($savjetnik)> parcele u ranjivom području (169 €/ha)</label>@endif
                        @if($on && $kod === '31.07')
                            <select wire:model="tvpvZona" class="form-input mt-1 ml-6 py-1 text-xs w-auto" @disabled($savjetnik)>
                                <option value="kontinentalna">kontinentalna nizinska (361 €/ha)</option><option value="brdsko">brdsko-planinska (255 €/ha)</option><option value="mediteranska">mediteranska (113 €/ha)</option>
                            </select>
                        @endif
                    </div>
                @endforeach
            </div>
            @unless($savjetnik)<button class="btn-xs-green mt-3 py-2">Spremi površine</button>@endunless
        </div>
    </form>

    @if($podaci['redovi']->isNotEmpty())
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-gray-900">Parcele i kulture {{ $godina }}.</h3>
            <p class="mt-1 text-sm text-gray-600">Ako kultura ulazi u drugu vezanu potporu (npr. grašak za tržnicu kao povrće), promijenite je u retku.</p>
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b text-left text-xs uppercase tracking-wide text-gray-500"><th class="py-2 pr-3">Parcela</th><th class="py-2 pr-3">Kultura</th><th class="py-2 pr-3 text-right">ha</th><th class="py-2 pr-3">Površina</th><th class="py-2">Vezana potpora</th></tr></thead>
                    <tbody>
                        @foreach($podaci['redovi'] as $r)
                            @php $sk = $r['vezana'] ? explode(':', $r['vezana'])[0] : 'ne'; @endphp
                            <tr class="border-b border-gray-100" wire:key="pk-{{ $r['kultura_id'] }}-{{ $godina }}">
                                <td class="py-2 pr-3 text-gray-700">{{ $r['parcela'] }}</td>
                                <td class="py-2 pr-3 text-gray-900">{{ $r['kultura'] }}</td>
                                <td class="py-2 pr-3 text-right tabular-nums">{{ $ha($r['ha']) }}</td>
                                <td class="py-2 pr-3 text-gray-600">{{ ['oranice' => 'oranica', 'trajni' => 'trajni nasad', 'travnjaci' => 'travnjak'][$r['vrsta']] }}</td>
                                <td class="py-2">
                                    <select wire:change="postaviVezanu({{ $r['kultura_id'] }}, $event.target.value)" class="form-input py-1 text-xs w-full min-w-[11rem] sm:w-auto" @disabled($savjetnik)>
                                        @foreach($vezaneNazivi as $k => $nz)<option value="{{ $k }}" @selected($k === $sk)>{{ $nz }}</option>@endforeach
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="rounded-xl bg-white p-5 text-sm text-gray-700 shadow-sm">
        <h3 class="font-semibold text-gray-900">Što nije u izračunu</h3>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            <li>IAKS mjere ruralnog razvoja (ekološki uzgoj, klopke, konfuzija, poljske trake, dobrobit životinja, izvorne pasmine) i potpora za sjeme (32.09).</li>
            <li>Umanjenja zbog kontrola, kašnjenja ili razlike u površini.</li>
            <li>Osnovna potpora računa se po pravu na plaćanje: prosjek je 130 €, a vrijednost vašeg prava može biti malo drukčija.</li>
        </ul>
        <p class="mt-3"><a href="{{ route('alat', 'kalkulator-potpora') }}" class="font-semibold text-green-700 underline">Kalkulator potpora bez prijave i objašnjenje →</a></p>
    </div>

    @if($poruka)
        <div wire:key="potpore-toast-{{ $porukaBroj }}" x-data="{ v: true }" x-init="setTimeout(() => v = false, 4000)" x-show="v" x-transition.opacity
             class="fixed bottom-4 left-1/2 z-50 -translate-x-1/2 rounded-lg bg-gray-900 px-4 py-2.5 text-sm text-white shadow-lg" role="status">💶 {{ $poruka }}</div>
    @endif
</div>
