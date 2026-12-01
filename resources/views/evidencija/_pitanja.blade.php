<h2>Česta pitanja</h2>
<div class="not-prose divide-y divide-gray-200 border-y border-gray-200">
    @foreach ($pitanja as [$pitanje, $odgovor])
        <details class="group py-4" @if($loop->first) open @endif>
            <summary class="flex cursor-pointer list-none [&::-webkit-details-marker]:hidden items-center justify-between gap-4 font-bold text-gray-900">
                <h3 class="text-base md:text-lg" style="margin:0;color:#111827;font-size:inherit">{{ $pitanje }}</h3>
                <span class="flex-none text-green-700 transition group-open:rotate-45 text-2xl leading-none" aria-hidden="true">+</span>
            </summary>
            <p class="mt-3 text-gray-600 leading-relaxed">{{ $odgovor }}</p>
        </details>
    @endforeach
</div>
