<div class="not-prose my-10 rounded-2xl bg-[#022a20] text-white p-7 md:p-9 flex flex-col md:flex-row md:items-center gap-5">
    <div class="flex-1">
        <p class="text-xl md:text-2xl font-extrabold">{{ $naslov }}</p>
        <p class="mt-1 text-white/75" style="margin-bottom:0">{{ $tekst }}</p>
    </div>
    <a href="{{ route('register') }}" class="inline-flex justify-center items-center gap-2 bg-[#86bc25] hover:bg-[#9ccf3e] text-[#022a20] font-bold px-6 py-3 rounded-xl transition whitespace-nowrap" style="color:#022a20;text-decoration:none">
        Registrirajte se besplatno <span aria-hidden="true">→</span>
    </a>
</div>
