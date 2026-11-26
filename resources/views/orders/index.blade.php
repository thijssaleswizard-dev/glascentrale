@extends('layouts.app')

@section('title', 'Bestellingen')
@section('header', 'Bestellingen')

@section('content')
<div class="space-y-6">
    <div class="fi-section overflow-hidden">
        <h2 class="px-6 py-4 font-semibold">Klaar voor bestelling</h2>
        <div class="divide-y divide-zinc-100 border-t border-zinc-100">
            @foreach($projectsNeedingPrep as $p)
                @php
                    $okCount = $p->elements->where('measurement_status', 'bestelmaat_gecontroleerd')->count();
                    $totalCount = $p->elements->count();
                @endphp
                <div class="px-6 py-3.5 flex items-center justify-between gap-4 text-sm">
                    <div>
                        <a href="{{ route('projects.show', ['project' => $p, 'tab' => 'werkvoorbereiding']) }}" class="font-semibold hover:text-gcn-green-darker">{{ $p->customer->name }}</a>
                        <div class="text-xs text-zinc-400">{{ $p->calculation_number }} · {{ $okCount }}/{{ $totalCount }} maten gecontroleerd</div>
                    </div>
                    <form action="{{ route('orders.generate', $p) }}" method="POST">
                        @csrf
                        <button type="submit" class="fi-btn-secondary px-3 py-1.5 text-xs">Bestelvoorstel</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    <div class="space-y-4">
        @forelse($orders as $order)
            @include('orders.partials.order-card', ['order' => $order])
        @empty
            <div class="fi-section p-10 text-center text-sm text-zinc-400">Nog geen bestellingen.</div>
        @endforelse
    </div>
</div>
@endsection
