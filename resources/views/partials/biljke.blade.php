{{-- Ocjena 1–5 prikazana biljkama i brojem: @include('partials.biljke', ['ocjena' => 4, 'velicina' => 'text-lg']) --}}
<span class="inline-flex items-center gap-2" role="img" aria-label="Ocjena {{ $ocjena }} od 5">
    <span class="inline-flex gap-0.5 {{ $velicina ?? 'text-base' }}">
        @for($i = 1; $i <= 5; $i++)
            <span aria-hidden="true" class="{{ $i <= $ocjena ? '' : 'grayscale opacity-25' }}">🌱</span>
        @endfor
    </span>
    <span aria-hidden="true" class="text-sm font-bold text-green-800">{{ $ocjena }}/5</span>
</span>
