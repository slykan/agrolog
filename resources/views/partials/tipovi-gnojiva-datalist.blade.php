{{-- prijedlozi za gnojivo u planu kalendara: gnojiva koja je korisnik već upisao + poznata gnojiva (App\Support\Gnojiva::POPIS) --}}
<datalist id="tipovi-gnojiva">
    @foreach(\App\Models\Gnojidba::where('user_id', auth()->id())->whereNotNull('tip_gnojiva')->distinct()->orderBy('tip_gnojiva')->pluck('tip_gnojiva')
        ->merge(array_keys(\App\Support\Gnojiva::POPIS))->unique(fn ($t) => mb_strtolower(trim($t))) as $tip)
        <option value="{{ $tip }}">
    @endforeach
</datalist>
