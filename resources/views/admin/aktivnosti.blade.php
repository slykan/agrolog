@php
    $vrijeme = fn ($t) => $t ? \Illuminate\Support\Carbon::parse($t)->timezone('Europe/Zagreb')->format('d.m.Y. H:i:s') : '—';
    $boje = ['stranica' => 'bg-gray-100 text-gray-700', 'izvoz' => 'bg-sky-100 text-sky-800', 'unos' => 'bg-green-100 text-green-800',
             'izmjena' => 'bg-amber-100 text-amber-800', 'brisanje' => 'bg-red-100 text-red-800', 'prijava' => 'bg-indigo-100 text-indigo-800',
             'registracija' => 'bg-purple-100 text-purple-800'];
    $uredaji = ['app' => '📱 app', 'mobitel' => '📱 mobitel', 'racunalo' => '💻 računalo'];
    $osnova = array_filter(['q' => $f['q'], 'od' => $f['od']->format('Y-m-d'), 'do' => $f['do']->format('Y-m-d'), 'uredaj' => $f['uredaj'],
        'modul' => $f['modul'], 'vrsta' => $f['vrsta'], 'korisnik' => $f['korisnik'], 'po' => $f['po'], 'filtriraj' => 1, 'bez_admina' => $f['bez_admina'] ? 1 : null]);
    $link = fn (array $izmjene) => route('admin.aktivnosti', array_filter(array_merge($osnova, $izmjene), fn ($v) => $v !== null && $v !== ''));
    $ime = fn ($u) => $u ? ($u->naziv_gospodarstva ? $u->name . ' · ' . $u->naziv_gospodarstva : $u->name) : 'obrisan korisnik';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Admin &mdash; dnevnik aktivnosti</h2>
            <a href="{{ route('admin.korisnici') }}" class="btn-secondary">Korisnici</a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-5">

            {{-- Filteri --}}
            <form method="GET" class="bg-white shadow rounded-lg p-4 grid grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-3 items-end text-sm">
                <input type="hidden" name="filtriraj" value="1">
                @if ($f['korisnik'])<input type="hidden" name="korisnik" value="{{ $f['korisnik'] }}">@endif
                <label class="col-span-2 block"><span class="text-xs text-gray-500">Traži (korisnik, gospodarstvo, opis)</span>
                    <input type="search" name="q" value="{{ $f['q'] }}" class="mt-1 w-full rounded-md border-gray-300 text-sm"></label>
                <label class="block"><span class="text-xs text-gray-500">Od</span>
                    <input type="date" name="od" value="{{ $f['od']->format('Y-m-d') }}" class="mt-1 w-full rounded-md border-gray-300 text-sm"></label>
                <label class="block"><span class="text-xs text-gray-500">Do</span>
                    <input type="date" name="do" value="{{ $f['do']->format('Y-m-d') }}" class="mt-1 w-full rounded-md border-gray-300 text-sm"></label>
                <label class="block"><span class="text-xs text-gray-500">Vrsta</span>
                    <select name="vrsta" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                        <option value="">Sve</option>
                        @foreach (\App\Models\Aktivnost::VRSTE as $k => $v)<option value="{{ $k }}" @selected($f['vrsta'] === $k)>{{ $v }}</option>@endforeach
                    </select></label>
                <label class="block"><span class="text-xs text-gray-500">Modul</span>
                    <select name="modul" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                        <option value="">Svi</option>
                        @foreach ($moduli as $m)<option value="{{ $m }}" @selected($f['modul'] === $m)>{{ $m }}</option>@endforeach
                    </select></label>
                <label class="block"><span class="text-xs text-gray-500">Uređaj</span>
                    <select name="uredaj" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                        <option value="">Svi</option>
                        @foreach ($uredaji as $k => $v)<option value="{{ $k }}" @selected($f['uredaj'] === $k)>{{ $v }}</option>@endforeach
                    </select></label>
                <div class="flex flex-col gap-2">
                    <label class="inline-flex items-center gap-2 text-xs text-gray-600"><input type="checkbox" name="bez_admina" value="1" @checked($f['bez_admina']) class="rounded border-gray-300 text-green-700"> bez admina</label>
                    <button class="px-4 py-2 rounded-md bg-green-700 text-white font-semibold hover:bg-green-800">Filtriraj</button>
                </div>
                <div class="col-span-full flex flex-wrap items-center gap-2 text-xs">
                    <span class="text-gray-500">Brzo:</span>
                    @foreach (['Danas' => [0, 0], 'Jučer' => [1, 1], '7 dana' => [6, 0], '30 dana' => [29, 0], '90 dana' => [89, 0]] as $n => [$a, $b])
                        <a href="{{ $link(['od' => now()->subDays($a)->format('Y-m-d'), 'do' => now()->subDays($b)->format('Y-m-d')]) }}" class="px-2 py-1 rounded border hover:bg-gray-50">{{ $n }}</a>
                    @endforeach
                    @if ($odabrani)
                        <span class="ml-2 px-2 py-1 rounded bg-green-50 border border-green-200 text-green-800">Korisnik: {{ $ime($odabrani) }}
                            <a href="{{ $link(['korisnik' => null]) }}" class="ml-1 font-bold" title="Makni">&times;</a></span>
                    @endif
                    <a href="{{ route('admin.aktivnosti') }}" class="ml-auto text-gray-500 hover:underline">Očisti filtere</a>
                </div>
            </form>

            {{-- Brojke --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
                <div class="bg-white shadow-sm rounded-xl p-3">
                    <div class="text-xs text-gray-500">Ukupno</div>
                    <div class="text-2xl font-bold text-gray-800">{{ number_format($ukupno, 0, ',', '.') }}</div>
                    <div class="text-xs text-gray-400">{{ $korisnika }} korisnika</div>
                </div>
                @foreach (\App\Models\Aktivnost::VRSTE as $k => $v)
                    <a href="{{ $link(['vrsta' => $f['vrsta'] === $k ? null : $k]) }}" class="bg-white shadow-sm rounded-xl p-3 hover:ring-2 hover:ring-green-600 {{ $f['vrsta'] === $k ? 'ring-2 ring-green-700' : '' }}">
                        <div class="text-xs text-gray-500">{{ $v }}</div>
                        <div class="text-2xl font-bold text-gray-800">{{ number_format($poVrsti[$k] ?? 0, 0, ',', '.') }}</div>
                    </a>
                @endforeach
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <div class="bg-white shadow rounded-lg p-4 lg:col-span-2">
                    <h3 class="font-semibold text-gray-800 mb-2 text-sm">Najaktivniji korisnici <span class="font-normal text-gray-400">(klik = samo taj korisnik)</span></h3>
                    <table class="min-w-full text-sm">
                        <thead class="text-xs text-gray-500 text-left"><tr><th class="py-1">Korisnik</th><th class="text-right">Ukupno</th><th class="text-right">Unosi/izmjene</th><th class="text-right">Zadnje</th></tr></thead>
                        <tbody>
                        @forelse ($najaktivniji as $r)
                            <tr class="border-t border-gray-100">
                                <td class="py-1.5"><a href="{{ $link(['korisnik' => $r->user_id]) }}" class="text-green-700 hover:underline">{{ $ime($r->user) }}</a></td>
                                <td class="text-right font-semibold">{{ $r->n }}</td>
                                <td class="text-right">{{ (int) $r->unosa }}</td>
                                <td class="text-right text-gray-500 whitespace-nowrap">{{ $vrijeme($r->zadnje) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-3 text-gray-400">Nema aktivnosti za odabrane filtere.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="bg-white shadow rounded-lg p-4">
                    <h3 class="font-semibold text-gray-800 mb-2 text-sm">Unosi po modulu</h3>
                    @forelse ($poModulu as $m => $n)
                        <a href="{{ $link(['modul' => $m]) }}" class="flex justify-between border-t border-gray-100 py-1.5 text-sm hover:text-green-700"><span>{{ $m }}</span><span class="font-semibold">{{ $n }}</span></a>
                    @empty
                        <p class="text-sm text-gray-400">Nema unosa.</p>
                    @endforelse
                </div>
            </div>

            {{-- Popis --}}
            <div class="bg-white shadow rounded-lg p-4">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3 text-sm">
                    <span class="text-gray-600">
                        @if ($ukupno) Prikazano {{ $zapisi->firstItem() }}–{{ $zapisi->lastItem() }} od {{ number_format($ukupno, 0, ',', '.') }} @else Nema zapisa @endif
                    </span>
                    <span class="flex items-center gap-1 text-xs text-gray-500">Po stranici:
                        @foreach ([25, 50, 100, 200] as $n)
                            <a href="{{ $link(['po' => $n, 'page' => null]) }}" class="px-2 py-0.5 rounded border {{ $f['po'] === $n ? 'bg-green-700 text-white border-green-700' : 'hover:bg-gray-50' }}">{{ $n }}</a>
                        @endforeach
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="text-xs text-gray-500 text-left border-b"><tr>
                            <th class="py-2 pr-3">Vrijeme</th><th class="pr-3">Korisnik</th><th class="pr-3">Vrsta</th><th class="pr-3">Modul</th><th class="pr-3">Opis</th><th>Uređaj</th>
                        </tr></thead>
                        <tbody>
                        @foreach ($zapisi as $a)
                            <tr class="border-b border-gray-100 align-top">
                                <td class="py-1.5 pr-3 whitespace-nowrap text-gray-500">{{ $vrijeme($a->created_at) }}</td>
                                <td class="pr-3">
                                    <a href="{{ $link(['korisnik' => $a->user_id, 'page' => null]) }}" class="text-green-700 hover:underline">{{ $a->user?->name ?? 'obrisan' }}</a>
                                    @if ($a->gospodarstvo)<div class="text-xs text-gray-500">u gospodarstvu: {{ $ime($a->gospodarstvo) }}</div>@endif
                                </td>
                                <td class="pr-3"><span class="px-2 py-0.5 rounded text-xs font-medium {{ $boje[$a->vrsta] ?? 'bg-gray-100' }}">{{ \App\Models\Aktivnost::VRSTE[$a->vrsta] ?? $a->vrsta }}</span></td>
                                <td class="pr-3 whitespace-nowrap">{{ $a->modul }}</td>
                                <td class="pr-3 text-gray-700">
                                    @if ($a->url && in_array($a->vrsta, ['stranica', 'izvoz'], true))
                                        <span title="{{ $a->url }}">{{ $a->opis }}</span>
                                    @else
                                        {{ $a->opis }}
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-xs text-gray-500">{{ $uredaji[$a->uredaj] ?? '' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $zapisi->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
