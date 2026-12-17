@extends('layouts.public', [
    'title' => 'Novosti'.($novosti->currentPage() > 1 ? ' – stranica '.$novosti->currentPage() : ''),
    'description' => 'Novosti o AgroLogu i propisima za evidenciju gnojidbe i prskanja: nove mogućnosti, rokovi i promjene obrazaca.',
    'active' => 'novosti',
    'ads' => false,
    'oglasMjesto' => 'novosti',
    'canonical' => $novosti->url($novosti->currentPage()),
])

@if ($novosti->onFirstPage())
    @push('head')
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($p) => ['@type' => 'Question', 'name' => $p[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $p[1]]], $pitanja),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endpush
@endif

@section('content')
    <span class="inline-block text-xs font-semibold uppercase tracking-widest text-green-600 bg-green-100 px-3 py-1 rounded-full mb-4">Novosti</span>
    <h1 class="text-4xl font-bold text-gray-900 mb-3">Novosti</h1>
    <p class="text-lg text-gray-500 mb-10">Što je novo u AgroLogu i što se mijenja u propisima o evidencijama.</p>
    <div class="space-y-5">
        @foreach ($novosti as $n)
            <a href="{{ route('novost', $n['slug']) }}" class="block border border-gray-200 rounded-2xl p-6 hover:border-green-400 hover:shadow-md transition">
                <div class="text-xs text-gray-400 mb-2">{{ \Illuminate\Support\Carbon::parse($n['date'])->format('d.m.Y.') }} · {{ $n['read'] }} čitanja</div>
                <h2 class="text-xl font-bold text-gray-900 mb-2">{{ $n['title'] }}</h2>
                <p class="text-gray-500">{{ $n['excerpt'] }}</p>
            </a>
        @endforeach
    </div>

    @if ($novosti->hasPages())
        <div class="mt-8">@include('partials.stranice', ['p' => $novosti])</div>
    @endif

    @if ($novosti->onFirstPage())
        <section class="mt-16" aria-labelledby="cesta-pitanja">
            <h2 id="cesta-pitanja" class="mb-6 text-2xl md:text-3xl font-extrabold text-gray-900 tracking-tight">Česta pitanja o evidenciji</h2>
            <div class="divide-y divide-gray-200 border-y border-gray-200">
                @foreach ($pitanja as [$pitanje, $odgovor])
                    <details class="group py-4" @if($loop->first) open @endif>
                        <summary class="flex cursor-pointer list-none [&::-webkit-details-marker]:hidden items-center justify-between gap-4 font-bold text-gray-900">
                            <h3 class="text-base md:text-lg">{{ $pitanje }}</h3>
                            <span class="flex-none text-green-700 transition group-open:rotate-45 text-2xl leading-none" aria-hidden="true">+</span>
                        </summary>
                        <p class="mt-3 text-gray-600 leading-relaxed">{{ $odgovor }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif
@endsection
