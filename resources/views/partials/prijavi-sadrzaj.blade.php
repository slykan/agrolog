{{-- "Prijavi sadržaj": $tip (prezentacija|proizvod), $id --}}
<div x-data="{ otvoreno: false, salje: false, gotovo: '', greska: '',
        async posalji(e) {
            this.salje = true; this.greska = '';
            try {
                const r = await fetch('{{ route('prijava-sadrzaja') }}', { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: new FormData(e.target) });
                const d = await r.json().catch(() => ({}));
                if (r.ok) { this.gotovo = d.poruka || 'Hvala, prijava je zaprimljena.'; } else { this.greska = r.status === 429 ? 'Previše prijava, pokušajte za minutu.' : 'Odaberite razlog i pokušajte ponovno.'; }
            } catch (_) { this.greska = 'Nema veze s poslužiteljem. Pokušajte ponovno.'; }
            this.salje = false;
        } }" class="{{ $class ?? 'mt-4' }}">
    <button type="button" @click="otvoreno = true" class="inline-flex items-center gap-1.5 text-xs text-gray-400 hover:text-red-600 transition">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21V4m0 0h11l-1.5 4L14 12H3"/></svg>
        Prijavi sadržaj
    </button>

    <div x-show="otvoreno" x-cloak class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center bg-black/50 p-4" @keydown.escape.window="otvoreno = false" @click.self="otvoreno = false">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <template x-if="gotovo">
                <div class="text-center">
                    <p class="text-3xl">✅</p>
                    <p class="mt-2 font-semibold text-gray-900" x-text="gotovo"></p>
                    <button type="button" @click="otvoreno = false" class="mt-4 rounded-lg bg-green-700 px-4 py-2 text-sm font-semibold text-white">Zatvori</button>
                </div>
            </template>
            <form x-show="!gotovo" @submit.prevent="posalji($event)" class="space-y-4">
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Prijavi sadržaj</h3>
                    <p class="mt-1 text-sm text-gray-500">Što nije u redu s ovim {{ $tip === 'proizvod' ? 'oglasom' : 'gospodarstvom' }}? Prijavu pregledavamo u roku od 24 sata.</p>
                </div>
                <input type="hidden" name="tip" value="{{ $tip }}">
                <input type="hidden" name="predmet_id" value="{{ $id }}">
                <input type="text" name="web_adresa" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                <div class="space-y-2">
                    @foreach(\App\Models\PrijavaSadrzaja::RAZLOZI as $k => $t)
                        <label class="flex items-center gap-2 text-sm text-gray-700"><input type="radio" name="razlog" value="{{ $k }}" required class="text-red-600 focus:ring-red-500"> {{ $t }}</label>
                    @endforeach
                </div>
                <textarea name="poruka" rows="3" maxlength="2000" placeholder="Pojašnjenje (nije obavezno)" class="w-full rounded-lg border-gray-300 text-sm focus:border-green-600 focus:ring-green-600"></textarea>
                @guest
                    <input type="email" name="email" maxlength="150" placeholder="Vaš e-mail, ako želite odgovor (nije obavezno)" class="w-full rounded-lg border-gray-300 text-sm focus:border-green-600 focus:ring-green-600">
                @endguest
                <p x-show="greska" x-text="greska" class="text-sm text-red-600"></p>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="otvoreno = false" class="rounded-lg px-4 py-2 text-sm text-gray-600 hover:bg-gray-100">Odustani</button>
                    <button type="submit" :disabled="salje" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-50">Pošalji prijavu</button>
                </div>
            </form>
        </div>
    </div>
</div>
