{{-- Ocjena 1–5 prikazana biljkama: @include('partials.biljke', ['ocjena' => 4, 'velicina' => 'text-lg']) --}}
<span class="inline-flex gap-0.5 {{ $velicina ?? 'text-base' }}" role="img" aria-label="Ocjena {{ $ocjena }} od 5">
    @for($i = 1; $i <= 5; $i++)
        <span aria-hidden="true" class="{{ $i <= $ocjena ? '' : 'grayscale opacity-25' }}">🌱</span>
    @endfor
</span>
