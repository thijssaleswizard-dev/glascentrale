@extends('layouts.app')

@section('title', 'Bestellingen')
@section('header', 'Bestellingen')

@section('content')
@php
    $stages = [
        ['key' => 'voorstel', 'label' => 'Voorstel', 'count' => $orders->where('status', 'voorstel')->count()],
        ['key' => 'vrijgegeven', 'label' => 'Besteld', 'count' => $orders->where('status', 'vrijgegeven')->count()],
        ['key' => 'bevestigd', 'label' => 'Bevestigd', 'count' => $orders->where('status', 'bevestigd')->count()],
        ['key' => 'deellevering', 'label' => 'Deellevering', 'count' => $orders->whereIn('status', ['gedeeltelijk_geleverd', 'afwijking'])->count()],
        ['key' => 'gereed', 'label' => 'Compleet', 'count' => $orders->whereIn('status', ['compleet', 'gereed_voor_uitvoering'])->count()],
    ];
@endphp

    <div class="space-y-6" x-data="{ filter: 'alle' }">
        {{-- Klikbare Leverstatus Pipeline --}}
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            @foreach($stages as $st)
                <button type="button" @click="filter = (filter === '{{ $st['key'] }}' ? 'alle' : '{{ $st['key'] }}')"
                    :class="filter === '{{ $st['key'] }}' ? '!border-[#89a8ba] bg-[#f1f5f8]/80' : ''"
                    class="fi-section fi-section-interactive p-4 text-left cursor-pointer">
                <div class="text-xs font-medium text-gcn-muted">{{ $st['label'] }}</div>
                <div class="font-display text-2xl font-semibold text-gcn-ink mt-1 tabular-nums">{{ $st['count'] }}</div>
            </button>
        @endforeach
    </div>

    {{-- Projecten klaar voor inkoop --}}
    @if($projectsNeedingPrep->isNotEmpty())
        <div class="fi-section overflow-hidden">
            <div class="px-6 py-4 border-b border-[#eef0f3] flex items-center justify-between">
                <h2 class="font-display font-semibold text-base text-gcn-ink">Werkvoorbereiding &amp; maatcontrole</h2>
                <span class="text-xs text-gcn-muted">{{ $projectsNeedingPrep->count() }} dossiers</span>
            </div>
            <div class="divide-y divide-[#eef0f3]">
                @foreach($projectsNeedingPrep as $p)
                    @php
                        $okCount = $p->elements->where('measurement_status', 'bestelmaat_gecontroleerd')->count();
                        $totalCount = $p->elements->count();
                        $ready = $totalCount > 0 && $okCount === $totalCount;
                    @endphp
                    <div class="px-6 py-3.5 flex flex-wrap items-center justify-between gap-4 text-sm hover:bg-[#f8f9fa] transition">
                        <div>
                            <a href="{{ route('projects.show', ['project' => $p, 'tab' => 'werkvoorbereiding']) }}" class="font-semibold text-gcn-ink hover:text-[#236e0f]">{{ $p->customer->name }}</a>
                            <div class="text-xs text-gcn-muted mt-0.5">{{ $p->calculation_number }} · {{ $p->site_city }} · <span class="{{ $ready ? 'text-[#236e0f] font-medium' : 'text-[#7c4d12] font-medium' }}">{{ $okCount }}/{{ $totalCount }} maten bevestigd</span></div>
                        </div>
                        <a href="{{ route('projects.show', ['project' => $p, 'tab' => 'werkvoorbereiding']) }}" class="fi-btn-secondary !min-h-[36px] text-xs">Open dossier</a>
                    </div>
                @endforeach
        </div>
    @endif

    {{-- Supplier Order Cards --}}
    <div class="space-y-4">
        @forelse($orders as $order)
            @php
                $grp = match (true) {
                    in_array($order->status, ['gedeeltelijk_geleverd', 'afwijking']) => 'deellevering',
                    in_array($order->status, ['compleet', 'gereed_voor_uitvoering']) => 'gereed',
                    default => $order->status,
                };
            @endphp
            <div x-show="filter === 'alle' || filter === '{{ $grp }}'">
                @include('orders.partials.order-card', ['order' => $order])
            </div>
        @empty
            <div class="fi-section p-10 text-center text-sm text-gcn-muted">Nog geen bestellingen.</div>
        @endforelse
</div>
@endsection