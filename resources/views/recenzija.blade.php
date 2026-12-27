<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">🌱 Vaša recenzija AgroLoga</h2>
    </x-slot>

    <div class="py-4 sm:py-6">
        <div class="max-w-2xl mx-auto px-3 sm:px-6 lg:px-8 space-y-4">
            @if(session('status'))
                <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm rounded-xl p-5 sm:p-6">
                <p class="text-gray-700">AgroLog razvijamo zajedno s poljoprivrednicima. <strong>Puno bi nam značilo</strong> da napišete par rečenica: što vam olakšava posao, što koristite najviše ili što bi trebalo popraviti.</p>
                <p class="mt-2 text-sm text-gray-600">📢 Recenzija se <strong>objavljuje na naslovnoj stranici</strong> agro-log.app s nazivom vašeg gospodarstva, nakon što je pregledamo. Možete je kasnije izmijeniti ili obrisati.</p>

                @if($recenzija)
                    <p class="mt-3 inline-block rounded-full px-3 py-1 text-xs font-medium {{ ['javno' => 'bg-green-100 text-green-800', 'na_pregledu' => 'bg-amber-100 text-amber-800', 'skriveno' => 'bg-gray-100 text-gray-700'][$recenzija->status()] }}">
                        {{ ['javno' => 'Objavljeno na naslovnoj', 'na_pregledu' => 'Čeka pregled', 'skriveno' => 'Nije objavljeno'][$recenzija->status()] }}
                    </p>
                @endif

                <form method="post" action="{{ route('recenzija.spremi') }}" class="mt-5 space-y-5"
                      x-data="{ ocjena: {{ (int) old('ocjena', $recenzija->ocjena ?? 0) }}, preko: 0 }">
                    @csrf
                    <div>
                        <p class="text-sm font-medium text-gray-700 mb-1">Ocjena</p>
                        <input type="hidden" name="ocjena" :value="ocjena || ''">
                        <div class="flex items-center gap-0.5 sm:gap-1" role="radiogroup" aria-label="Ocjena od 1 do 5" @mouseleave="preko = 0">
                            @for($i = 1; $i <= 5; $i++)
                                <button type="button" role="radio" :aria-checked="ocjena === {{ $i }}" aria-label="{{ $i }} od 5"
                                        @click="ocjena = {{ $i }}" @mouseenter="preko = {{ $i }}"
                                        class="text-[2.5rem] sm:text-5xl leading-none p-1 rounded-lg transition hover:scale-110 focus:outline-none focus:ring-2 focus:ring-green-500"
                                        :class="(preko || ocjena) >= {{ $i }} ? '' : 'grayscale opacity-25'">🌱</button>
                            @endfor
                        </div>
                        <p class="mt-1 h-5 text-sm font-medium text-green-800" x-text="['', 'Slabo', 'Može bolje', 'Dobro', 'Vrlo dobro', 'Odlično!'][preko || ocjena]"></p>
                        @error('ocjena')<p class="text-red-600 text-sm mt-1">{{ $message }}</p>@enderror
                    </div>

                    <label class="block">
                        <span class="text-sm font-medium text-gray-700">Vaše iskustvo</span>
                        <textarea name="tekst" rows="5" maxlength="800" required class="form-input w-full mt-1"
                                  placeholder="npr. Evidenciju prskanja sad vodim na mobitelu odmah na polju, a za kontrolu samo ispišem PDF.">{{ old('tekst', $recenzija->tekst ?? '') }}</textarea>
                        @error('tekst')<span class="text-red-600 text-sm">{{ $message }}</span>@enderror
                    </label>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">Potpis (naziv gospodarstva)</span>
                            <input name="potpis" maxlength="150" required value="{{ old('potpis', $recenzija->potpis ?? $potpis) }}" class="form-input w-full mt-1">
                            @error('potpis')<span class="text-red-600 text-sm">{{ $message }}</span>@enderror
                        </label>
                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">Mjesto <span class="text-gray-400 font-normal">neobavezno</span></span>
                            <input name="mjesto" maxlength="100" value="{{ old('mjesto', $recenzija->mjesto ?? $mjesto) }}" placeholder="npr. Čepin" class="form-input w-full mt-1">
                        </label>
                    </div>

                    <label class="flex items-start gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="pristanak" value="1" @checked(old('pristanak', (bool) $recenzija)) class="mt-0.5 rounded border-gray-300 text-green-700">
                        <span>Slažem se da se ova recenzija, s potpisom i mjestom, objavi na naslovnoj stranici agro-log.app.</span>
                    </label>
                    @error('pristanak')<p class="text-red-600 text-sm -mt-3">{{ $message }}</p>@enderror

                    <div class="flex flex-wrap items-center gap-3">
                        <button class="btn-primary">{{ $recenzija ? 'Spremi izmjene' : 'Pošalji recenziju' }}</button>
                        <a href="{{ route('dashboard') }}" class="text-sm text-gray-600 underline">Natrag</a>
                    </div>
                </form>

                @if($recenzija)
                    <form method="post" action="{{ route('recenzija.obrisi') }}" class="mt-6 border-t pt-4" onsubmit="return confirm('Obrisati recenziju? Više se neće prikazivati na naslovnoj.')">
                        @csrf @method('delete')
                        <button class="text-sm text-red-700 underline">Obriši moju recenziju</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
