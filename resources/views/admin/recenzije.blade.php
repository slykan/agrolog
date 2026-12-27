<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Admin &mdash; recenzije</h2>
            <a href="{{ route('home') }}#recenzije" target="_blank" class="text-sm text-green-700 hover:underline">Naslovna &rarr;</a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto px-3 sm:px-6 lg:px-8 space-y-4">
            @if(session('status'))
                <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif
            <p class="text-sm text-gray-600">Na naslovnoj su samo odobrene. Svaka izmjena korisnika vraća recenziju na pregled. Ne mijenjamo tekst korisnika: ili objavimo ili ne.</p>

            @forelse($sve as $r)
                @php $s = $r->status(); @endphp
                <div class="bg-white shadow-sm rounded-xl p-5">
                    <div class="flex flex-wrap items-center gap-2">
                        @include('partials.biljke', ['ocjena' => $r->ocjena, 'velicina' => 'text-lg'])
                        <span class="font-bold text-gray-900">{{ $r->potpis }}</span>
                        @if($r->mjesto)<span class="text-sm text-gray-500">{{ $r->mjesto }}</span>@endif
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ ['javno' => 'bg-green-100 text-green-800', 'na_pregledu' => 'bg-amber-100 text-amber-800', 'skriveno' => 'bg-gray-100 text-gray-700'][$s] }}">{{ ['javno' => 'javno', 'na_pregledu' => 'čeka', 'skriveno' => 'skriveno'][$s] }}</span>
                    </div>
                    <p class="mt-2 text-gray-700 whitespace-pre-line break-words">{{ $r->tekst }}</p>
                    <p class="mt-2 text-xs text-gray-500">{{ $r->user?->name }} ({{ $r->user?->email }}) · {{ $r->updated_at->format('d.m.Y. H:i') }}</p>
                    <div class="mt-3 flex gap-2">
                        @if($s !== 'javno')
                            <form method="post" action="{{ route('admin.recenzije.odobri', $r) }}">@csrf<button class="btn-xs-green">Odobri i objavi</button></form>
                        @endif
                        @if($s !== 'skriveno')
                            <form method="post" action="{{ route('admin.recenzije.sakrij', $r) }}">@csrf<button class="btn-xs-red">{{ $s === 'javno' ? 'Skini s naslovne' : 'Ne objavljuj' }}</button></form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-gray-500 text-center py-10">Još nema recenzija.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
