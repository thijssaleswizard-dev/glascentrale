@extends('layouts.app')

@section('title', 'Bestellingen')
@section('header', 'Bestellingen')

@section('content')
    @php
        $stages = [
            ['key' => 'alle', 'label' => 'Alle', 'count' => $orders->count()],
            ['key' => 'voorstel', 'label' => 'Voorstel', 'count' => $orders->where('status', 'voorstel')->count()],
            ['key' => 'vrijgegeven', 'label' => 'Besteld', 'count' => $orders->where('status', 'vrijgegeven')->count()],
            ['key' => 'bevestigd', 'label' => 'Bevestigd', 'count' => $orders->where('status', 'bevestigd')->count()],
            ['key' => 'deellevering', 'label' => 'Deellevering', 'count' => $orders->whereIn('status', ['gedeeltelijk_geleverd', 'afwijking'])->count()],
            ['key' => 'gereed', 'label' => 'Compleet', 'count' => $orders->whereIn('status', ['compleet', 'gereed_voor_uitvoering'])->count()],
        ];
    @endphp

    <div class="space-y-6" x-data="{ filter: 'alle' }">
        {{-- Filament Stijl Filter Tabs --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="fi-tabs">
                @foreach($stages as $st)
                    <button type="button" @click="filter = '{{ $st['key'] }}'"
                        :class="filter === '{{ $st['key'] }}' ? 'fi-tabs-item-active' : ''" class="fi-tabs-item">
                        <span>{{ $st['label'] }}</span>
                        <span class="text-[11px] text-gcn-muted tabular-nums">{{ $st['count'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Hoofdtabel: Leveranciersbestellingen (Filament Resource Table) --}}
        @include('orders.partials.orders-table', ['orders' => $orders])
    </div>
@endsection