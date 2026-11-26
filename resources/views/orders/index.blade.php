@extends('layouts.app')

@section('title', 'Werkvoorbereiding & Bestellingen')
@section('header', 'Werkvoorbereiding & Bestellingen')

@section('content')
<div class="space-y-6" x-data="{ statusFilter: 'alle' }">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="text-xs font-medium text-zinc-500">Werkvoorbereiding &amp; Bestellen › Overzicht</div>
            <h1 class="text-2xl font-bold tracking-tight text-zinc-950 mt-0.5">Werkvoorbereiding &amp; Leveranciersbestellingen</h1>
        </div>
        <a href="{{ route('ai.index') }}" class="fi-btn-secondary px-3.5 py-2 text-xs">
            Bestelbevestiging vergelijken met AI →
        </a>
    </div>
    {{-- De 5 exacte leverstatussen uit §4 als klikbare Apple-filterkaarten --}}
    @php
        $orderCards = [
            ['key' => 'voorstel', 'label' => 'Bestelvoorstel', 'count' => $orders->where('status', 'voorstel')->count(), 'tone' => 'text-gcn-slate'],
            ['key' => 'vrijgegeven', 'label' => '1. Besteld', 'count' => $orders->where('status', 'vrijgegeven')->count(), 'tone' => 'text-gcn-slate'],
            ['key' => 'bevestigd', 'label' => '2. Bevestigd', 'count' => $orders->where('status', 'bevestigd')->count(), 'tone' => 'text-gcn-slate'],
            ['key' => 'gedeeltelijk', 'label' => '3. Gedeeltelijk / Afw.', 'count' => $orders->whereIn('status', ['gedeeltelijk_geleverd', 'afwijking'])->count(), 'tone' => 'text-amber-700'],
            ['key' => 'compleet', 'label' => '4. Compleet', 'count' => $orders->where('status', 'compleet')->count(), 'tone' => 'text-gcn-slate'],
            ['key' => 'gereed_voor_uitvoering', 'label' => '5. Gereed voor uitv.', 'count' => $orders->where('status', 'gereed_voor_uitvoering')->count(), 'tone' => 'text-gcn-green-darker'],
        ];
    @endphp
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @foreach($orderCards as $oc)
            <button type="button"
                    @click="statusFilter = (statusFilter === '{{ $oc['key'] }}' ? 'alle' : '{{ $oc['key'] }}')"
                    :class="statusFilter === '{{ $oc['key'] }}' ? 'ring-2 ring-gcn-green-dark bg-gcn-green-soft/40' : ''"
                    class="apple-card apple-card-interactive p-4 text-left cursor-pointer">
                <div class="text-xs text-gcn-muted">{{ $oc['label'] }}</div>
                <div class="text-2xl font-bold {{ $oc['tone'] }} tabular-nums mt-1.5">{{ $oc['count'] }}</div>
            </button>
        @endforeach
    </div>

    {{-- Projecten in werkvoorbereiding --}}
    <div class="apple-card overflow-hidden">
        <div class="px-6 py-4 border-b border-gcn-border/80 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-semibold text-gcn-slate text-sm">Werkpakketten & Bestelmaatcontrole (§4)</h2>
                <p class="text-xs text-gcn-muted mt-0.5">Calculatiematen en gecontroleerde bestelmaten hebben afzonderlijke statussen. Herhaalde verwerking levert geen dubbele bestellingen op.</p>
            </div>
            <a href="{{ route('ai.index') }}" class="text-xs font-semibold text-gcn-green-darker hover:underline">Bestelbevestiging vergelijken met AI →</a>
        </div>
        <div class="divide-y divide-gcn-border/70">
            @foreach($projectsNeedingPrep as $p)
                @php
                    $okCount = $p->elements->where('measurement_status', 'bestelmaat_gecontroleerd')->count();
                    $totalCount = $p->elements->count();
                    $allOk = $totalCount > 0 && $okCount === $totalCount;
                    $pct = $totalCount > 0 ? round(($okCount / $totalCount) * 100) : 0;
                @endphp
                <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-4 text-sm hover:bg-gcn-surface/70 transition">
                    <div>
                        <a href="{{ route('projects.show', ['project' => $p, 'tab' => 'werkvoorbereiding']) }}" class="font-bold text-gcn-slate hover:text-gcn-green-darker">
                            {{ $p->calculation_number }}
                        </a>
                        <span class="text-gcn-muted mx-1.5">·</span>
                        <span class="font-medium text-gcn-slate">{{ $p->title }}</span>
                        <div class="text-xs text-gcn-muted mt-0.5">
                            {{ $p->customer->name }} • {{ $p->site_city }}
                            • Offerteversie v{{ $p->work_package_locked_version ?? $p->active_version_number }}
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-4 text-xs">
                        <div class="w-40 space-y-1">
                            <span class="block {{ $allOk ? 'text-gcn-green-darker font-semibold' : 'text-amber-700 font-medium' }}">
                                {{ $okCount }}/{{ $totalCount }} bestelmaten gecontroleerd
                            </span>
                            <div class="h-1.5 w-full rounded-full bg-gcn-canvas overflow-hidden">
                                <div class="h-full rounded-full {{ $allOk ? 'bg-gcn-green-dark' : 'bg-amber-500' }}" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                        <a href="{{ route('projects.show', ['project' => $p, 'tab' => 'werkvoorbereiding']) }}" class="btn-apple-secondary px-3 py-1.5 text-xs">
                            Werkpakket openen
                        </a>
                        <form action="{{ route('orders.generate', $p) }}" method="POST">
                            @csrf
                            <button type="submit" class="{{ $allOk ? 'btn-apple-primary' : 'btn-apple-dark' }} px-3.5 py-1.5 text-xs">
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
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-gcn-slate text-sm">Bestelvoorstellen & Leveranciersbestellingen</h2>
            <button x-show="statusFilter !== 'alle'" x-cloak @click="statusFilter = 'alle'" class="text-xs font-medium text-gcn-green-darker hover:underline cursor-pointer">
                Toon alle bestellingen ({{ $orders->count() }})
            </button>
        </div>
        @forelse($orders as $order)
            @php $filterGroup = in_array($order->status, ['gedeeltelijk_geleverd', 'afwijking']) ? 'gedeeltelijk' : $order->status; @endphp
            <div x-show="statusFilter === 'alle' || statusFilter === '{{ $filterGroup }}'" x-transition.opacity>
                @include('orders.partials.order-card', ['order' => $order])
            </div>
        @empty
            <div class="apple-card p-10 text-center text-sm text-gcn-muted">Geen bestellingen aanwezig.</div>
        @endforelse
    </div>
</div>
@endsection
