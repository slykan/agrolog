{{-- Jedna preporuka Savjetodavne službe: lijevi rub u boji sektora, datum, županije, naslov, sažetak, poveznica na izvor --}}
@php $boja = $boje[$p->sektori[0] ?? ''][1] ?? '#0d9488'; @endphp
<article class="rounded-lg border bg-white p-4 {{ $istaknuta ? 'border-green-600 ring-2 ring-green-100' : 'border-gray-200' }}" style="border-left: 5px solid {{ $boja }}">
    <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-gray-500">
        <span>{{ $hr($p->objavljeno_at) }}</span>
        @foreach($p->zupanije as $z)<span class="rounded bg-gray-100 px-1.5 py-0.5 text-gray-700">{{ $z }}</span>@endforeach
        @foreach($p->sektori as $s)<span class="font-semibold uppercase tracking-wide" style="color: {{ $boje[$s][1] ?? '#0d9488' }}">{{ $boje[$s][0] ?? $s }}</span>@endforeach
        @if($istaknuta)<span class="rounded bg-green-100 px-1.5 py-0.5 font-medium text-green-800">nova</span>@endif
    </p>
    <h3 class="mt-1 font-semibold text-gray-900">{{ $p->naslov }}</h3>
    @if($p->sazetak)<p class="mt-1 text-sm text-gray-600">{{ $p->sazetak }}</p>@endif
    <a href="{{ $p->link }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-medium text-green-700 underline">Pročitaj cijelu preporuku na savjetodavna.mps.hr ↗</a>
</article>
