<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">🧪 Analiza tla · {{ \App\Models\Parcela::oznaka($parcela->arkod_broj, $parcela->rucno_ucrtana, $parcela->naziv) }}</h2>
            <a href="{{ route('parcele') }}" class="text-sm text-green-700 hover:underline">← Parcele</a>
        </div>
    </x-slot>
    @php
        $zadnja = $analize->first();
        $status = $zadnja?->status();
        $broj = fn ($v) => $v === null ? '–' : rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
    @endphp

    <div class="py-3 sm:py-6">
        <div class="max-w-4xl mx-auto px-2 sm:px-6 lg:px-8 space-y-4">
            @if(session('status'))
                <p class="rounded-lg bg-green-50 border border-green-200 px-4 py-2 text-sm text-green-800">{{ session('status') }}</p>
            @endif

            {{-- stanje --}}
            <div class="rounded-lg p-5 shadow {{ match ($status) { 'isteklo' => 'bg-red-50 border border-red-200', 'uskoro' => 'bg-amber-50 border border-amber-200', 'ok' => 'bg-white', default => 'bg-white' } }}">
                @if(! $zadnja)
                    <p class="font-semibold text-gray-800">Za ovu parcelu još nije upisana analiza tla.</p>
                    <p class="mt-1 text-sm text-gray-600">Analiza tla radi se najmanje svake {{ \App\Models\AnalizaTla::VRIJEDI_GODINA }} godine. Upišite datum zadnje analize (i rezultate, ako ih imate), pa ćemo vas podsjetiti {{ \App\Models\AnalizaTla::PODSJETI_DANA }} dana prije nego istekne.</p>
                @else
                    <p class="text-xs uppercase tracking-wide text-gray-500">Zadnja analiza</p>
                    <p class="mt-1 text-2xl font-bold {{ $status === 'isteklo' ? 'text-red-700' : ($status === 'uskoro' ? 'text-amber-700' : 'text-green-800') }}">
                        {{ $zadnja->datum->format('d.m.Y.') }}
                        <span class="text-base font-semibold">· {{ $status === 'isteklo' ? 'istekla ' : 'vrijedi do ' }}{{ $zadnja->vrijediDo()->format('d.m.Y.') }}</span>
                    </p>
                    <p class="mt-1 text-sm text-gray-600">
                        @if($status === 'isteklo') Vrijeme je za novu analizu tla.
                        @elseif($status === 'uskoro') Ističe za {{ (int) now()->startOfDay()->diffInDays($zadnja->vrijediDo()) }} dana: naručite uzorkovanje na vrijeme.
                        @else Podsjetit ćemo vas {{ \App\Models\AnalizaTla::PODSJETI_DANA }} dana prije isteka (zvono i obavijest na mobitel).
                        @endif
                    </p>
                @endif
            </div>

            {{-- upis --}}
            <details class="rounded-lg bg-white p-5 shadow" @if(! $zadnja || $errors->any() || in_array($status, ['isteklo', 'uskoro'], true)) open @endif>
                <summary class="cursor-pointer font-semibold text-green-800">+ Upiši analizu tla</summary>
                <form method="post" action="{{ route('parcela.analiza-tla.spremi', $parcela) }}" class="mt-4 space-y-4">
                    @csrf
                    @if($errors->any())
                        <div class="rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-700">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
                    @endif
                    <div class="grid gap-3 sm:grid-cols-3">
                        <label class="block text-sm text-gray-700">Datum analize *
                            <input type="date" name="datum" value="{{ old('datum') }}" max="{{ now()->format('Y-m-d') }}" required class="form-input mt-1 block w-full">
                        </label>
                        <label class="block text-sm text-gray-700">Laboratorij
                            <input type="text" name="laboratorij" value="{{ old('laboratorij') }}" maxlength="150" placeholder="npr. HAPIH, FAZOS" class="form-input mt-1 block w-full">
                        </label>
                        <label class="block text-sm text-gray-700">Oznaka uzorka
                            <input type="text" name="oznaka_uzorka" value="{{ old('oznaka_uzorka') }}" maxlength="60" class="form-input mt-1 block w-full">
                        </label>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-700">Rezultati (nije obavezno, prepišite s nalaza)</p>
                        <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            @foreach(\App\Models\AnalizaTla::STAVKE as $k => [$naziv, $jed])
                                <label class="block text-xs text-gray-600">{{ $naziv }}{{ $jed ? ' (' . $jed . ')' : '' }}
                                    <input type="number" step="any" min="0" inputmode="decimal" name="{{ $k }}" value="{{ old($k) }}" class="form-input mt-1 block w-full">
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <label class="block text-sm text-gray-700">Napomena (preporuka laboratorija, kalcizacija, gnojidba…)
                        <textarea name="napomena" maxlength="1000" rows="2" class="form-input mt-1 block w-full">{{ old('napomena') }}</textarea>
                    </label>
                    @if($ostale->isNotEmpty())
                        <details class="rounded-md border border-gray-200 p-3" @if(old('i_za')) open @endif>
                            <summary class="cursor-pointer text-sm text-gray-700">Isti uzorak vrijedi i za druge parcele? Označite ih</summary>
                            <div class="mt-2 grid gap-1 sm:grid-cols-2">
                                @foreach($ostale as $o)
                                    <label class="flex items-center gap-2 text-sm text-gray-700">
                                        <input type="checkbox" name="i_za[]" value="{{ $o->id }}" @checked(in_array($o->id, old('i_za', []))) class="rounded border-gray-300 text-green-700">
                                        {{ \App\Models\Parcela::oznaka($o->arkod_broj, $o->rucno_ucrtana, $o->naziv) }} <span class="text-gray-400">{{ number_format($o->povrsina_ha, 2, ',', '.') }} ha</span>
                                    </label>
                                @endforeach
                            </div>
                        </details>
                    @endif
                    <button type="submit" class="btn-primary">Spremi analizu</button>
                </form>
            </details>

            {{-- povijest --}}
            @foreach($analize as $a)
                <div class="rounded-lg bg-white p-5 shadow" style="border-left: 5px solid {{ $loop->first ? ['isteklo' => '#b91c1c', 'uskoro' => '#d97706', 'ok' => '#15803d'][$a->status()] : '#cbd5e1' }}">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <p class="font-semibold text-gray-800">{{ $a->datum->format('d.m.Y.') }}
                            <span class="text-sm font-normal text-gray-500">{{ collect([$a->laboratorij, $a->oznaka_uzorka ? 'uzorak ' . $a->oznaka_uzorka : null])->filter()->implode(' · ') }}</span></p>
                        <form method="post" action="{{ route('analiza-tla.obrisi', $a) }}" onsubmit="return confirm('Obrisati ovu analizu tla?')">
                            @csrf @method('delete')
                            <button type="submit" class="text-xs text-red-600 underline">Obriši</button>
                        </form>
                    </div>
                    @php $ima = collect(array_keys(\App\Models\AnalizaTla::STAVKE))->filter(fn ($k) => $a->$k !== null); @endphp
                    @if($ima->isNotEmpty())
                        <dl class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            @foreach($ima as $k)
                                <div class="rounded-md bg-gray-50 px-3 py-2">
                                    <dt class="text-xs text-gray-500">{{ \App\Models\AnalizaTla::STAVKE[$k][0] }}</dt>
                                    <dd class="font-semibold text-gray-800">{{ $broj($a->$k) }} <span class="text-xs font-normal text-gray-500">{{ \App\Models\AnalizaTla::STAVKE[$k][1] }}</span></dd>
                                    @if($o = \App\Models\AnalizaTla::ocjena($k, $a->$k))<dd class="text-xs text-gray-600">{{ $o }}</dd>@endif
                                </div>
                            @endforeach
                        </dl>
                    @else
                        <p class="mt-1 text-sm text-gray-500">Upisan samo datum.</p>
                    @endif
                    @if($a->napomena)<p class="mt-2 text-sm text-gray-700">{{ $a->napomena }}</p>@endif
                </div>
            @endforeach
            @if($analize->contains(fn ($a) => $a->p2o5 !== null || $a->k2o !== null || $a->ph_kcl !== null || $a->humus !== null))
                <p class="text-xs text-gray-500">Ocjene (kiselo, slabo opskrbljeno…) su okvirne, prema uobičajenim granicama za AL-metodu. Mjerodavno je tumačenje i preporuka laboratorija.</p>
            @endif
        </div>
    </div>
</x-app-layout>
