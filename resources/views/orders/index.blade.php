@extends('layouts.app')

@section('title', 'Werkvoorbereiding & Bestellingen')
@section('header', 'Werkvoorbereiding & Bestellingen')

@section('content')
<div class="space-y-8">
    {{-- De 5 exacte leverstatussen uit §4 ("Overzicht van besteld, bevestigd, gedeeltelijk geleverd, compleet en gereed voor uitvoering") --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="bg-white rounded-xl border border-gcn-border p-4">
            <div class="text-xs text-gcn-muted">Bestelvoorstel</div>
            <div class="text-xl font-bold text-gcn-slate tabular-nums mt-1">{{ $orders->where('status', 'voorstel')->count() }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gcn-border p-4">
            <div class="text-xs text-gcn-muted">1. Besteld</div>
            <div class="text-xl font-bold text-gcn-slate tabular-nums mt-1">{{ $orders->where('status', 'vrijgegeven')->count() }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gcn-border p-4">
            <div class="text-xs text-gcn-muted">2. Bevestigd</div>
            <div class="text-xl font-bold text-gcn-slate tabular-nums mt-1">{{ $orders->where('status', 'bevestigd')->count() }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gcn-border p-4">
            <div class="text-xs text-gcn-muted">3. Gedeeltelijk geleverd</div>
            <div class="text-xl font-bold text-amber-700 tabular-nums mt-1">{{ $orders->whereIn('status', ['gedeeltelijk_geleverd', 'afwijking'])->count() }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gcn-border p-4">
            <div class="text-xs text-gcn-muted">4. Compleet</div>
            <div class="text-xl font-bold text-gcn-slate tabular-nums mt-1">{{ $orders->where('status', 'compleet')->count() }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gcn-border p-4">
            <div class="text-xs text-gcn-muted">5. Gereed voor uitvoering</div>
            <div class="text-xl font-bold text-gcn-green-darker tabular-nums mt-1">{{ $orders->where('status', 'gereed_voor_uitvoering')->count() }}</div>
        </div>
    </div>

    {{-- Projecten in werkvoorbereiding --}}
    <div class="bg-white rounded-xl border border-gcn-border overflow-hidden">
        <div class="px-6 py-4 border-b border-gcn-border flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-semibold text-gcn-slate text-sm">Werkpakketten & Bestelmaatcontrole (§4)</h2>
                <p class="text-xs text-gcn-muted mt-0.5">Calculatiematen en gecontroleerde bestelmaten hebben afzonderlijke statussen. Herhaalde verwerking levert geen dubbele bestellingen op.</p>
            </div>
            <a href="{{ route('ai.index') }}" class="text-xs font-medium text-gcn-green-darker hover:underline">Bestelbevestiging vergelijken met AI →</a>
        </div>
        <div class="divide-y divide-gcn-border">
            @foreach($projectsNeedingPrep as $p)
                @php
                    $okCount = $p->elements->where('measurement_status', 'bestelmaat_gecontroleerd')->count();
                    $totalCount = $p->elements->count();
                    $allOk = $totalCount > 0 && $okCount === $totalCount;
                @endphp
                <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-4 text-sm">
                    <div>
                        <a href="{{ route('projects.show', ['project' => $p, 'tab' => 'werkvoorbereiding']) }}" class="font-semibold text-gcn-slate hover:text-gcn-green-darker">
                            {{ $p->calculation_number }}
                        </a>
                        <span class="text-gcn-muted mx-1.5">·</span>
                        <span>{{ $p->title }}</span>
                        <div class="text-xs text-gcn-muted mt-0.5">
                            {{ $p->customer->name }} • {{ $p->site_city }}
                            • Offerteversie v{{ $p->work_package_locked_version ?? $p->active_version_number }}
                        </div>
                    </div>
                    <div class="flex items-center gap-4 text-xs">
                        <span class="{{ $allOk ? 'text-gcn-green-darker font-medium' : 'text-amber-700 font-medium' }}">
                            {{ $okCount }}/{{ $totalCount }} bestelmaten gecontroleerd
                        </span>
                        <a href="{{ route('projects.show', ['project' => $p, 'tab' => 'werkvoorbereiding']) }}" class="text-gcn-slate-light hover:text-gcn-slate font-medium">
                            Werkpakket openen
                        </a>
                        <form action="{{ route('orders.generate', $p) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-gcn-slate text-white font-medium hover:bg-gcn-slate-dark cursor-pointer">
                                Genereer bestelvoorstel
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Leveranciersbestellingen --}}
    <div class="space-y-4">
        <h2 class="font-semibold text-gcn-slate text-sm">Bestelvoorstellen & Leveranciersbestellingen</h2>
        @forelse($orders as $order)
            @include('orders.partials.order-card', ['order' => $order])
        @empty
            <div class="bg-white rounded-xl border border-gcn-border p-10 text-center text-sm text-gcn-muted">Geen bestellingen aanwezig.</div>
        @endforelse
    </div>
</div>
@endsection
