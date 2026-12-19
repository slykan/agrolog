{{-- Puls (puls.on-click.hr): statistika posjeta bez kolačića i bez spremanja IP adrese. Samo na produkciji.
     S ključem (PULS_PROXY_KEY u .env) ide preko agro-log.app/s/…, inače izravno na Puls (Brave to blokira). --}}
@production
@php
    // chat podrška: prijavljeni korisnik ju je isključio u profilu ili iz samog chata
    $bezChata = auth()->check() && ! auth()->user()->chat_podrska;
@endphp
@auth
<script>
    (function () {
        var kljuc = 'puls-chat-off-{{ config('services.puls.site') }}';
        @unless($bezChata)
        // uključeno u profilu: makni skrivanje s ovog uređaja (npr. nakon ponovnog uključivanja u profilu)
        try { localStorage.removeItem(kljuc); } catch (x) {}
        @endunless
        // "Ne prikazuj chat podršku" u chatu: spremi i u profil, da vrijedi na svim uređajima
        window.addEventListener('puls:chat-iskljucen', function () {
            var t = document.querySelector('meta[name=csrf-token]');
            fetch(@json(route('profile.chat')), { method: 'PATCH', credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': t ? t.content : '' },
                body: JSON.stringify({ ukljuceno: false }) }).catch(function () {});
        });
    })();
</script>
@endauth
@if(config('services.puls.key'))
<script defer src="/s/app.js" data-site="{{ config('services.puls.site') }}" data-api="/s/e" data-veza="/s/veza?id={id}"@if($bezChata) data-bez-chata @endif></script>
@else
<script defer src="{{ config('services.puls.url') }}/p.js" data-site="{{ config('services.puls.site') }}"@if($bezChata) data-bez-chata @endif></script>
@endif
@endproduction
