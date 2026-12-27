{{--
    Gumb „Podijeli”: na mobitelu otvara izbornik sustava (navigator.share), na računalu mali izbornik
    WhatsApp / Viber / Facebook / LinkedIn / E-mail / Kopiraj link. Naslov, opis i slika u pregledu linka
    dolaze iz og: oznaka stranice (layouts/public).
    @include('partials.podijeli', ['naslov' => ..., 'tekst' => ..., 'traka' => true])  (+ 'dolje' => true: izbornik ispod gumba)
--}}
@php
    $pUrl = $url ?? url()->current();
    $pNaslov = $naslov ?? 'AgroLog';
    $pTekst = $tekst ?? '';
    $pPoruka = trim($pNaslov . ' ' . $pUrl);
@endphp
<div class="podijeli no-print relative inline-block" data-podijeli data-url="{{ $pUrl }}" data-naslov="{{ $pNaslov }}" data-tekst="{{ $pTekst }}">
    <button type="button" data-podijeli-gumb aria-haspopup="true" aria-expanded="false"
        class="{{ ($traka ?? false) ? 'bg-green-600 hover:bg-green-700 text-white px-5 py-2.5 text-sm' : 'border border-gray-300 hover:border-green-600 text-gray-700 hover:text-green-700 px-3 py-1.5 text-xs' }} inline-flex items-center gap-2 rounded-lg font-semibold transition">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/></svg>
        Podijeli
    </button>
    <div data-podijeli-izbor hidden class="absolute {{ (($traka ?? false) && ! ($dolje ?? false)) ? 'left-0 sm:left-auto sm:right-0 bottom-full mb-2' : (($dolje ?? false) ? 'left-1/2 -translate-x-1/2 top-full mt-2' : 'left-0 top-full mt-2') }} z-50 w-48 rounded-xl border border-gray-200 bg-white p-1.5 text-sm shadow-xl">
        <a class="block rounded-lg px-3 py-2 hover:bg-green-50 hover:text-green-700" href="https://wa.me/?text={{ rawurlencode($pPoruka) }}" target="_blank" rel="noopener">WhatsApp</a>
        <a class="block rounded-lg px-3 py-2 hover:bg-green-50 hover:text-green-700" href="viber://forward?text={{ rawurlencode($pPoruka) }}">Viber</a>
        <a class="block rounded-lg px-3 py-2 hover:bg-green-50 hover:text-green-700" href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($pUrl) }}" target="_blank" rel="noopener">Facebook</a>
        <a class="block rounded-lg px-3 py-2 hover:bg-green-50 hover:text-green-700" href="https://www.linkedin.com/sharing/share-offsite/?url={{ rawurlencode($pUrl) }}" target="_blank" rel="noopener">LinkedIn</a>
        <a class="block rounded-lg px-3 py-2 hover:bg-green-50 hover:text-green-700" href="mailto:?subject={{ rawurlencode($pNaslov) }}&body={{ rawurlencode(trim($pTekst . "\n\n" . $pUrl)) }}">E-mail</a>
        <button type="button" class="block w-full rounded-lg px-3 py-2 text-left hover:bg-green-50 hover:text-green-700" data-podijeli-kopiraj>Kopiraj link</button>
    </div>
</div>
@once
@push('scripts')
<script>
document.addEventListener('click', async (e) => {
    const gumb = e.target.closest('[data-podijeli-gumb]');
    document.querySelectorAll('[data-podijeli-izbor]').forEach(m => { if (!gumb || !m.parentElement.contains(gumb)) m.hidden = true; });
    if (gumb) {
        const o = gumb.closest('[data-podijeli]');
        const podaci = { title: o.dataset.naslov, text: o.dataset.tekst, url: o.dataset.url };
        if (navigator.share && matchMedia('(pointer: coarse)').matches) {
            try { await navigator.share(podaci); return; } catch (err) { if (err && err.name === 'AbortError') return; }
        }
        const m = o.querySelector('[data-podijeli-izbor]');
        m.hidden = !m.hidden;
        gumb.setAttribute('aria-expanded', String(!m.hidden));
        return;
    }
    const kop = e.target.closest('[data-podijeli-kopiraj]');
    if (kop) {
        const url = kop.closest('[data-podijeli]').dataset.url;
        try { await navigator.clipboard.writeText(url); } catch (err) { prompt('Kopiraj link:', url); return; }
        kop.textContent = 'Link kopiran ✓';
        setTimeout(() => { kop.textContent = 'Kopiraj link'; }, 2000);
    }
});
</script>
@endpush
@endonce
