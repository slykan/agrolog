@php
    $fmt = fn ($l, $d = 0) => number_format((float) $l, $d, ',', '.');
    $posto = $iz['posto'];
    $boja = $posto === null ? 'bg-gray-300' : ($posto >= 90 ? 'bg-red-500' : ($posto >= 80 ? 'bg-amber-500' : 'bg-green-600'));
    $jz = $godina - 1;
@endphp
<div class="space-y-4">
    {{-- pregled --}}
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="max-w-2xl">
                <h3 class="font-semibold text-gray-900">Plavi dizel za {{ $godina }}.</h3>
                <p class="mt-1 text-sm text-gray-600">Okvirna količina iz vaših parcela i kultura iz {{ $jz }}. godine (Jedinstveni zahtjev {{ $jz }}.) i upisane stoke, po Prilogu 1 pravilnika. Mjerodavna je količina koju Agencija izračuna do 15.01.{{ $godina }}. i koja je na kartici goriva.</p>
            </div>
            <select wire:model.live="godina" class="form-input py-1.5 pr-8 text-sm w-auto" aria-label="Godina">
                @foreach($godine as $g)<option value="{{ $g }}">{{ $g }}.</option>@endforeach
            </select>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-lg bg-gray-50 px-4 py-3">
                <div class="text-xs uppercase tracking-wide text-gray-500">Izračun AgroLoga</div>
                <div class="mt-1 text-2xl font-bold text-gray-900">{{ $fmt($iz['procjena']) }} <span class="text-sm font-medium text-gray-500">l</span></div>
                <div class="text-xs text-gray-500">{{ $fmt($iz['ha'], 2) }} ha @if($iz['litara_stoka']) · stoka {{ $fmt($iz['litara_stoka']) }} l @endif</div>
            </div>
            <div class="rounded-lg bg-gray-50 px-4 py-3">
                <div class="text-xs uppercase tracking-wide text-gray-500">Odobreno (kartica)</div>
                <div class="mt-1 text-2xl font-bold text-gray-900">{{ $iz['odobreno'] !== null ? $fmt($iz['odobreno']) : '—' }} @if($iz['odobreno'] !== null)<span class="text-sm font-medium text-gray-500">l</span>@endif</div>
                <div class="text-xs text-gray-500">{{ $iz['odobreno'] !== null ? 'upisano ispod' : 'upišite kad stigne' }}</div>
            </div>
            <div class="rounded-lg bg-gray-50 px-4 py-3">
                <div class="text-xs uppercase tracking-wide text-gray-500">Potrošeno</div>
                <div class="mt-1 text-2xl font-bold text-gray-900">{{ $fmt($iz['potroseno']) }} <span class="text-sm font-medium text-gray-500">l</span></div>
                <div class="text-xs text-gray-500">iz evidencije goriva @if($kvota && (float) $kvota->korekcija_l != 0) · usklađeno s karticom @endif</div>
            </div>
            <div @class(['rounded-lg px-4 py-3', 'bg-red-50' => $posto !== null && $posto >= 90, 'bg-amber-50' => $posto !== null && $posto >= 80 && $posto < 90, 'bg-green-50' => $posto !== null && $posto < 80, 'bg-gray-50' => $posto === null])>
                <div class="text-xs uppercase tracking-wide text-gray-500">Ostalo</div>
                <div class="mt-1 text-2xl font-bold text-gray-900">{{ $iz['ostalo'] !== null ? $fmt($iz['ostalo']) : '—' }} @if($iz['ostalo'] !== null)<span class="text-sm font-medium text-gray-500">l</span>@endif</div>
                <div class="text-xs text-gray-500">{{ $posto !== null ? 'potrošeno ' . $posto . ' %' : 'nakon upisa odobrene količine' }}</div>
            </div>
        </div>

        @if($posto !== null)
            <div class="mt-4 h-3 w-full overflow-hidden rounded-full bg-gray-100" role="progressbar" aria-valuenow="{{ min(100, $posto) }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-3 rounded-full {{ $boja }}" style="width: {{ min(100, max(1, $posto)) }}%"></div>
            </div>
            <div class="mt-1 flex justify-between text-xs text-gray-400"><span>0</span><span>80 %</span><span>{{ $fmt($iz['odobreno']) }} l</span></div>
            @if($posto >= 100)
                <p class="mt-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-900">⚠ Potrošeno je više od odobrenog. Višak se oduzima od količine za {{ $godina + 1 }}. (pravilnik, čl. 10.).</p>
            @elseif($posto >= 80)
                <p class="mt-3 rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-900">Potrošeno je {{ $posto }} % kvote. AgroLog javlja obavijest na 80 % i 90 %.</p>
            @endif
        @endif

        @if(! $pratiGorivo && ! $savjetnik)
            <div class="mt-4 rounded-md bg-blue-50 px-3 py-2 text-sm text-blue-900">
                Potrošnja se zbraja iz evidencije goriva, a praćenje goriva je isključeno.
                <form method="post" action="{{ route('profile.gorivo') }}" class="inline">@csrf @method('patch')<input type="hidden" name="prati" value="1"><button class="font-semibold underline">Uključi praćenje goriva</button></form>
                ili upisujte točenja u <a href="{{ route('troskovi') }}" class="font-semibold underline">Troškovima</a>.
            </div>
        @endif
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        {{-- odobrena količina i usklađenje --}}
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-gray-900">Odobrena količina</h3>
            <p class="mt-1 text-sm text-gray-600">Broj litara koje je Agencija odobrila za {{ $godina }}. (provjera stanja kartice: Fina, 01 6128 877).</p>
            <form wire:submit="spremi" class="mt-3 flex flex-wrap items-end gap-2">
                <label class="block text-sm">
                    <span class="text-gray-700">Litara</span>
                    <input type="number" wire:model="odobreno" min="0" step="1" inputmode="numeric" class="form-input mt-1 w-36" placeholder="{{ $fmt($iz['procjena']) }}" @disabled($savjetnik)>
                </label>
                @unless($savjetnik)<button class="btn-xs-green py-2">Spremi</button>@endunless
            </form>
            @error('odobreno')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            @if($iz['odobreno'] !== null && abs($iz['odobreno'] - $iz['procjena']) >= 1 && $iz['procjena'] > 0)
                <p class="mt-2 text-xs text-gray-500">Razlika prema izračunu AgroLoga: {{ $iz['odobreno'] > $iz['procjena'] ? '+' : '−' }}{{ $fmt(abs($iz['odobreno'] - $iz['procjena'])) }} l. Provjerite jesu li sve parcele i kulture iz {{ $jz }}. upisane, ili stoka ispod.</p>
            @endif

            @if($iz['odobreno'] !== null && ! $savjetnik)
                <div class="mt-5 border-t border-gray-100 pt-4">
                    <h4 class="text-sm font-semibold text-gray-800">Uskladi s karticom</h4>
                    <p class="mt-1 text-xs text-gray-500">Ako niste upisivali sva točenja, upišite koliko je litara sad na kartici. AgroLog će potrošnju uskladiti s tim stanjem.</p>
                    <form wire:submit="uskladi" class="mt-2 flex flex-wrap items-end gap-2">
                        <input type="number" wire:model="naKartici" min="0" step="1" inputmode="numeric" class="form-input w-36" placeholder="na kartici, l" aria-label="Stanje na kartici u litrama">
                        <button class="btn-xs-green py-2">Uskladi</button>
                        @if($kvota && (float) $kvota->korekcija_l != 0)
                            <button type="button" wire:click="ponistiUskladjenje" class="text-xs text-gray-500 underline">Poništi usklađenje ({{ $kvota->korekcija_l > 0 ? '+' : '' }}{{ $fmt($kvota->korekcija_l) }} l)</button>
                        @endif
                    </form>
                    @error('naKartici')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            @endif
        </div>

        {{-- stoka --}}
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-gray-900">Stoka, perad i pčele</h3>
            <p class="mt-1 text-sm text-gray-600">Broj iz potpora ili evidencija za {{ $jz }}. Perad u kljunovima (računaju se puna uvjetna grla), pčele u košnicama (30 košnica = seleća jedinica).</p>
            <form wire:submit="spremi" class="mt-3">
                <div class="grid grid-cols-1 gap-x-4 gap-y-2 sm:grid-cols-2">
                    @foreach($vrsteStoke as $k => $s)
                        <label class="flex items-center justify-between gap-2 text-sm" wire:key="stoka-{{ $k }}-{{ $godina }}">
                            <span class="text-gray-700">{{ $s['naziv'] }} <span class="text-xs text-gray-400">{{ $s['l'] }} l{{ isset($s['kljunova']) ? '/UG' : (isset($s['kosnica']) ? '/SJ' : '/grlo') }}</span></span>
                            <input type="number" wire:model="stoka.{{ $k }}" min="0" step="1" inputmode="numeric" class="form-input w-24 py-1 text-right" placeholder="0" aria-label="{{ $s['naziv'] }}, {{ $s['jed'] }}" @disabled($savjetnik)>
                        </label>
                        @error('stoka.' . $k)<p class="text-xs text-red-600 sm:col-span-2">{{ $message }}</p>@enderror
                    @endforeach
                </div>
                @unless($savjetnik)<button class="btn-xs-green mt-3 py-2">Spremi stoku</button>@endunless
            </form>
        </div>
    </div>

    {{-- parcele --}}
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <h3 class="font-semibold text-gray-900">Izračun iz parcela ({{ $jz }}.)</h3>
        @if($iz['redovi']->isEmpty())
            <p class="mt-2 text-sm text-gray-600">Za {{ $jz }}. nema kultura na parcelama. Dodajte parcele i kulture u <a href="{{ route('parcele') }}" class="font-semibold text-green-700 underline">Parcelama</a> ili ih <a href="{{ route('novost', 'uvoz-parcela-iz-jedinstvenog-zahtjeva') }}" class="font-semibold text-green-700 underline">uvezite iz Jedinstvenog zahtjeva</a>.</p>
        @else
            <p class="mt-1 text-sm text-gray-600">Ako je kultura u krivoj skupini (npr. povrće na oranici), promijenite skupinu u retku.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach($iz['po_kategoriji'] as $k)
                    <span class="rounded-full bg-green-50 px-3 py-1 text-xs text-green-900">{{ $k['naziv'] }}: <b>{{ $fmt($k['ha'], 2) }} ha × {{ $k['l_ha'] }} l = {{ $fmt($k['litara']) }} l</b></span>
                @endforeach
            </div>
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b text-left text-xs uppercase tracking-wide text-gray-500"><th class="py-2 pr-3">Parcela</th><th class="py-2 pr-3">Kultura</th><th class="py-2 pr-3 text-right">ha</th><th class="py-2 pr-3">Skupina (l/ha)</th><th class="py-2 text-right">Litara</th></tr></thead>
                    <tbody>
                        @foreach($iz['redovi'] as $r)
                            <tr class="border-b border-gray-100" wire:key="red-{{ $r['kultura_id'] }}-{{ $godina }}">
                                <td class="py-2 pr-3 text-gray-700">{{ $r['parcela'] }}</td>
                                <td class="py-2 pr-3 text-gray-900">{{ $r['kultura'] }}</td>
                                <td class="py-2 pr-3 text-right tabular-nums">{{ $fmt($r['ha'], 2) }}</td>
                                <td class="py-2 pr-3">
                                    <select wire:change="postaviKategoriju({{ $r['kultura_id'] }}, $event.target.value)" class="form-input w-full min-w-[12rem] py-1 text-xs sm:w-auto" aria-label="Skupina za {{ $r['kultura'] }}" @disabled($savjetnik)>
                                        @foreach($kategorije as $kk => $kat)<option value="{{ $kk }}" @selected($kk === $r['kategorija'])>{{ $kat['kratko'] }} ({{ $kat['l'] }})</option>@endforeach
                                    </select>
                                </td>
                                <td class="py-2 text-right font-semibold tabular-nums">{{ $fmt($r['litara']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr class="font-semibold"><td class="py-2 pr-3" colspan="2">Ukupno površine</td><td class="py-2 pr-3 text-right tabular-nums">{{ $fmt($iz['ha'], 2) }}</td><td></td><td class="py-2 text-right tabular-nums">{{ $fmt($iz['litara_povrsine']) }}</td></tr></tfoot>
                </table>
            </div>
        @endif
    </div>

    <div class="rounded-xl bg-white p-5 text-sm text-gray-700 shadow-sm">
        <h3 class="font-semibold text-gray-900">Dobro je znati</h3>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            <li>Količina za {{ $godina }}. računa se iz Jedinstvenog zahtjeva za {{ $jz }}. Agencija je izračuna do 15.01.{{ $godina }}., a dodatnu količinu (novi korisnici ili veća površina) do 30.09.{{ $godina }}.</li>
            <li>Neiskorištene litre ne prenose se u iduću godinu (čl. 10. st. 3.).</li>
            <li>Ako potrošite više od odobrenog, višak se oduzima od količine za sljedeću godinu, a ako to nije moguće, plaća se trošarina (čl. 10. st. 4.).</li>
            <li>Plavi dizel smije se točiti samo u poljoprivredne strojeve i registrirana vozila za pčelarstvo (čl. 10. st. 1.).</li>
        </ul>
        <p class="mt-3"><a href="{{ route('alat', 'kalkulator-plavog-dizela') }}" class="font-semibold text-green-700 underline">Više o plavom dizelu i kalkulator bez prijave →</a></p>
    </div>

    @if($poruka)
        <div wire:key="dizel-toast-{{ $porukaBroj }}" x-data="{ v: true }" x-init="setTimeout(() => v = false, 4000)" x-show="v" x-transition.opacity
             class="fixed bottom-4 left-1/2 z-50 -translate-x-1/2 rounded-lg bg-gray-900 px-4 py-2.5 text-sm text-white shadow-lg" role="status">
            ⛽ {{ $poruka }}
        </div>
    @endif
</div>
