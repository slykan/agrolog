<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Prijave sadržaja</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if(session('status'))
                <div class="rounded-lg bg-green-50 border border-green-200 p-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <div class="flex flex-wrap gap-2">
                @foreach(['nova' => 'Nove', 'uklonjeno' => 'Uklonjeno', 'odbaceno' => 'Odbačeno', 'sve' => 'Sve'] as $k => $t)
                    <a href="{{ route('admin.prijave', ['status' => $k]) }}" class="rounded-full px-4 py-1.5 text-sm font-medium {{ $status === $k ? 'bg-green-700 text-white' : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50' }}">
                        {{ $t }}{{ $k !== 'sve' ? ' (' . ($broj[$k] ?? 0) . ')' : '' }}
                    </a>
                @endforeach
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg divide-y divide-gray-100">
                @forelse($prijave as $pr)
                    @php $predmet = $pr->predmet(); @endphp
                    <div class="p-4 flex flex-col md:flex-row md:items-start gap-3">
                        <div class="flex-1 min-w-0 text-sm">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">{{ $pr->tip === 'prezentacija' ? 'Gospodarstvo' : 'Proizvod' }}</span>
                                @if($predmet)
                                    <a href="{{ $pr->tip === 'prezentacija' ? route('gospodarstvo', $predmet->slug) : route('trznica.proizvod', $predmet->id) }}" target="_blank" class="font-semibold text-green-800 underline">{{ $predmet->naziv }}</a>
                                @else
                                    <span class="text-gray-400">(obrisano)</span>
                                @endif
                                <span class="text-xs text-gray-400">{{ $pr->created_at->timezone('Europe/Zagreb')->format('d.m.Y. H:i') }}</span>
                            </div>
                            <p class="mt-1 font-medium text-red-700">{{ $pr->razlogTekst() }}</p>
                            @if($pr->poruka)<p class="mt-1 text-gray-700 whitespace-pre-line break-words">{{ $pr->poruka }}</p>@endif
                            <p class="mt-1 text-xs text-gray-500">Prijavio: {{ $pr->user?->name ? $pr->user->name . ' · ' : '' }}{{ $pr->email ?: 'anonimno' }}</p>
                            @if($pr->status !== 'nova')
                                <p class="mt-1 text-xs text-gray-500">{{ $pr->status === 'uklonjeno' ? 'Uklonjeno' : 'Odbačeno' }} {{ $pr->rijeseno_at?->timezone('Europe/Zagreb')->format('d.m.Y. H:i') }}</p>
                            @endif
                        </div>
                        @if($pr->status === 'nova')
                            <div class="flex gap-2 shrink-0">
                                @if($predmet)
                                    <form method="POST" action="{{ route('admin.prijave.ukloni', $pr) }}" onsubmit="return confirm('{{ $pr->tip === 'prezentacija' ? 'Sakriti prezentaciju s popisa? Vlasnik dobiva mail s razlogom.' : 'Obrisati proizvod s tržnice?' }}')">
                                        @csrf
                                        <button class="rounded-lg bg-red-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-red-700">{{ $pr->tip === 'prezentacija' ? 'Sakrij' : 'Obriši' }}</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.prijave.odbaci', $pr) }}">
                                    @csrf
                                    <button class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">Odbaci</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="p-6 text-sm text-gray-500">Nema prijava.</p>
                @endforelse
            </div>
            {{ $prijave->links() }}
        </div>
    </div>
</x-app-layout>
