<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Preporuke Savjetodavne službe</h2>
    </x-slot>
    @php
        $hr = fn ($d) => $d->timezone('Europe/Zagreb')->format('d.m.Y.');
        $boje = ['ratarstvo' => ['Ratarstvo', '#b45309'], 'vocarstvo' => ['Voćarstvo i maslinarstvo', '#008300'], 'vinogradarstvo' => ['Vinogradarstvo', '#a24ea8']];
    @endphp
    <div class="py-3 sm:py-6">
        <div class="max-w-4xl mx-auto px-2 sm:px-4 lg:px-6 space-y-4">
            <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-gray-700">
                <p>Preporuke za zaštitu bilja koje objavljuje Savjetodavna služba Ministarstva poljoprivrede, šumarstva i ribarstva na
                    <a href="https://savjetodavna.mps.hr/preporuke-zastita-bilja/" target="_blank" rel="noopener" class="font-medium text-green-800 underline">savjetodavna.mps.hr</a>.
                    Ovdje je naslov i kratki sažetak; cijela preporuka je na izvornoj stranici.</p>
                @if($moje)
                    <p class="mt-2">Kad izađe nova preporuka za <strong>{{ implode(', ', $moje) }}</strong> (županije vaših parcela), dobit ćete obavijest na mobitel.</p>
                @else
                    <p class="mt-2">Za obavijesti po županiji dodajte parcelu na karti. Županija se određuje iz položaja parcele.</p>
                @endif
                <p class="mt-2 text-xs text-gray-500">AgroLog nije državna aplikacija niti je povezan sa Savjetodavnom službom. Mjerodavna je izvorna objava i etiketa sredstva.</p>
            </div>

            <div class="flex flex-wrap gap-2 text-sm">
                @if($moje)
                    <a href="{{ route('savjetodavna') }}" class="rounded-full border px-3 py-1 {{ ! $sve && ! $odabrana ? 'border-green-700 bg-green-700 text-white' : 'border-gray-300 bg-white text-gray-700' }}">Moje županije</a>
                @endif
                <a href="{{ route('savjetodavna', ['sve' => 1]) }}" class="rounded-full border px-3 py-1 {{ $sve && ! $odabrana ? 'border-green-700 bg-green-700 text-white' : 'border-gray-300 bg-white text-gray-700' }}">Sve županije</a>
                <form method="get" action="{{ route('savjetodavna') }}">
                    <select name="zupanija" onchange="this.form.submit()" class="form-input py-1 text-sm">
                        <option value="">Odaberite županiju…</option>
                        @foreach(\App\Support\Zupanije::NAZIVI as $z)
                            <option value="{{ $z }}" @selected($odabrana === $z)>{{ $z }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            @foreach(array_filter([$istaknuta]) as $p)
                @include('partials.savjetodavna-preporuka', ['p' => $p, 'istaknuta' => true])
            @endforeach
            @forelse($preporuke as $p)
                @include('partials.savjetodavna-preporuka', ['p' => $p, 'istaknuta' => false])
            @empty
                <p class="rounded-lg border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500">
                    U zadnja tri mjeseca nema preporuka za {{ $zupanije ? implode(', ', $zupanije) : 'odabrano' }}.
                    <a href="{{ route('savjetodavna', ['sve' => 1]) }}" class="text-green-700 underline">Prikaži sve županije</a>
                </p>
            @endforelse
        </div>
    </div>
</x-app-layout>
