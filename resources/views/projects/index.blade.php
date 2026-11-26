@extends('layouts.app')

@section('title', 'Calculatie & Opname')
@section('header', 'Calculatie & Opname')

@section('content')
<div class="space-y-6" x-data="{ showNewModal: false, searchQuery: '' }">
    {{-- ==================== FILAMENT RESOURCE HEADER (`fi-header`) ==================== --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="text-xs font-medium text-zinc-500">Calculatie &amp; Opname › Overzicht</div>
            <h1 class="text-2xl font-bold tracking-tight text-zinc-950 mt-0.5">Calculaties &amp; Projectdossiers</h1>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('settings.export-csv') }}" class="fi-btn-secondary px-3.5 py-2 text-xs">
                Export CSV
            </a>
            <button @click="showNewModal = !showNewModal" class="fi-btn-primary px-4 py-2 text-xs">
                <span x-text="showNewModal ? 'Sluiten' : '+ Nieuwe calculatie & opname'"></span>
            </button>
        </div>
    </div>

    {{-- Uitklapbaar Filament Form Section: Nieuwe Calculatie & Opname (alle 9 velden uit §3) --}}
    <div x-show="showNewModal" x-cloak x-transition class="fi-section overflow-hidden">
        <div class="px-6 py-4 border-b border-zinc-200/80 bg-zinc-50/60 flex items-center justify-between">
            <div>
                <h2 class="font-bold text-zinc-950 text-sm">Nieuwe calculatie &amp; projectopname (§3)</h2>
                <p class="text-xs text-zinc-500 mt-0.5">
                    Legt klant, adres, afstand, datum, calculatienummer, versie (v1), objecttype, windlastgebied en gebouwhoogte vast op actieve prijslijst <strong>{{ $priceLists->firstWhere('is_active', true)?->code }}</strong>.
                </p>
            </div>
            <button @click="showNewModal = false" class="text-xs font-semibold text-zinc-500 hover:text-zinc-900 cursor-pointer">Sluiten ✕</button>
        </div>

        <form action="{{ route('projects.store') }}" method="POST" class="p-6 grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Klant (Robaws relatie)</label>
                <select name="customer_id" required class="w-full px-3 py-2 text-sm">
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->city }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Projectomschrijving</label>
                <input type="text" name="title" required placeholder="Bijv. Vervangen voor- en achtergevel HR++ beglazing" class="w-full px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Datum opname / calculatie</label>
                <input type="date" name="calculation_date" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Adres</label>
                <input type="text" name="site_address" required placeholder="Oosterstraat 42" class="w-full px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Postcode</label>
                    <input type="text" name="site_postal_code" required placeholder="9711 NV" class="w-full px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-zinc-700 mb-1">Plaats</label>
                    <input type="text" name="site_city" required placeholder="Groningen" class="w-full px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Afstand (km enkel)</label>
                <input type="number" name="distance_km" value="22" min="0" required class="w-full px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Objecttype (BTW-regel)</label>
                <select name="object_type" required class="w-full px-3 py-2 text-sm">
                    @foreach(\App\Models\Project::OBJECT_TYPES as $k => $lbl)
                        <option value="{{ $k }}">{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Windlastgebied</label>
                <select name="wind_zone" required class="w-full px-3 py-2 text-sm">
                    @foreach(\App\Models\Project::WIND_ZONES as $k => $lbl)
                        <option value="{{ $k }}" @selected($k === 'II')>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Gebouwhoogte (m)</label>
                <input type="number" step="0.1" name="building_height_m" value="6.5" min="1" required class="w-full px-3 py-2 text-sm">
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Bereikbaarheid &amp; bijzonderheden</label>
                <input type="text" name="accessibility_notes" placeholder="Bijv. Voorgevel bereikbaar vanaf stoep; achtergevel rolsteiger nodig" class="w-full px-3 py-2 text-sm">
            </div>
            <div class="md:col-span-3 flex flex-wrap items-center justify-between gap-4 pt-3 border-t border-zinc-200">
                <div class="flex flex-wrap gap-4 text-xs text-zinc-700">
                    <span class="text-zinc-500 font-semibold">Benodigd materieel:</span>
                    @foreach(\App\Services\CalculationRuleEngine::EQUIPMENT_OPTIONS as $eqKey => $eqLabel)
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="required_equipment[]" value="{{ $eqKey }}" class="rounded border-zinc-300 text-gcn-green-dark">
                            {{ $eqLabel }}
                        </label>
                    @endforeach
                </div>
                <button type="submit" class="fi-btn-primary px-5 py-2 text-xs">
                    Aanmaken &amp; openen →
                </button>
            </div>
        </form>
    </div>

    {{-- ==================== FILAMENT RESOURCE TABLE (`fi-ta-ctn`) ==================== --}}
    <div class="fi-section overflow-hidden">
        {{-- Table Toolbar: Filter Tabs + Search --}}
        <div class="px-6 py-3.5 border-b border-zinc-200/80 flex flex-wrap items-center justify-between gap-3 bg-zinc-50/40">
            <div class="fi-tabs">
                <a href="{{ route('projects.index') }}"
                   class="fi-tabs-item {{ ! $statusFilter ? 'fi-tabs-item-active' : '' }}">
                    Alle
                </a>
                @foreach(['calculatie' => 'Calculatie', 'werkvoorbereiding' => 'Werkvoorbereiding', 'besteld' => 'Besteld', 'in_uitvoering' => 'Uitvoering', 'gereed' => 'Gereed'] as $key => $label)
                    <a href="{{ route('projects.index', ['status' => $key]) }}"
                       class="fi-tabs-item {{ $statusFilter === $key ? 'fi-tabs-item-active' : '' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="relative">
                <svg class="w-4 h-4 text-zinc-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="search" x-model="searchQuery" placeholder="Filter op klant, plaats of nr..."
                       class="text-xs pl-9 pr-3 py-1.5 w-60">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs font-semibold text-zinc-600 border-b border-zinc-200/90 bg-zinc-50/80">
                    <tr>
                        <th class="px-6 py-3.5">Calculatienr., Versie &amp; Klant</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5">Oppervlakte</th>
                        <th class="px-4 py-3.5">Bestelmaten &amp; Materiaal</th>
                        <th class="px-6 py-3.5 text-right">Offerte incl. BTW</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70">
                    @foreach($projects as $project)
                        @php
                            $v = $project->versions->first();
                            $mat = $project->materialStatusSummary();
                            $confirmedCount = $project->elements->where('measurement_status', 'bestelmaat_gecontroleerd')->count();
                            $totalEl = $project->elements->count();
                            $pct = $totalEl > 0 ? round(($confirmedCount / $totalEl) * 100) : 0;
                            $searchStr = strtolower($project->calculation_number.' '.$project->title.' '.$project->customer->name.' '.$project->site_city);
                            $statusBadge = in_array($project->status, ['opdracht', 'in_uitvoering', 'gereed']) ? 'fi-badge-success' : 'fi-badge-info';
                        @endphp
                        <tr x-show="!searchQuery || '{{ addslashes($searchStr) }}'.includes(searchQuery.toLowerCase())"
                            class="hover:bg-zinc-50/80 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('projects.show', $project) }}" class="font-bold text-zinc-950 hover:text-gcn-green-darker">
                                        {{ $project->calculation_number }}
                                    </a>
                                    <span class="fi-badge fi-badge-gray">v{{ $project->active_version_number }}</span>
                                    <span class="text-xs text-zinc-500">• {{ $project->calculation_date->format('d-m-Y') }} • {{ $project->priceList->code }}</span>
                                </div>
                                <div class="text-sm font-semibold text-zinc-800 mt-0.5">{{ $project->title }}</div>
                                <div class="text-xs text-zinc-500 mt-0.5">{{ $project->customer->name }} • {{ $project->site_address }}, {{ $project->site_city }} ({{ $project->distance_km }} km) • Windlast {{ $project->wind_zone }} ({{ $project->building_height_m }}m)</div>
                            </td>
                            <td class="px-4 py-4">
                                <span class="fi-badge {{ $statusBadge }}">
                                    {{ $project->statusMeta()['label'] }}
                                </span>
                                @if($project->robaws_project_id)
                                    <div class="text-[11px] text-zinc-400 mt-1 font-mono">{{ $project->robaws_project_id }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-xs tabular-nums text-zinc-600">
                                <div class="font-semibold text-zinc-900">{{ $project->elements->sum('quantity') }} ruiten ({{ number_format((float) ($v?->total_actual_m2 ?? $project->elements->sum('actual_area_m2')), 2, ',', '.') }} m² werk.)</div>
                                <div class="text-zinc-500 mt-0.5">{{ number_format((float) ($v?->total_billing_m2 ?? $project->elements->sum('billing_area_m2')), 2, ',', '.') }} m² factuur</div>
                            </td>
                            <td class="px-4 py-4 text-xs">
                                <div class="w-40 space-y-1">
                                    <div class="{{ $confirmedCount === $totalEl && $totalEl > 0 ? 'text-gcn-green-darker font-semibold' : 'text-amber-700 font-semibold' }}">
                                        {{ $confirmedCount }}/{{ $totalEl }} bestelmaten gecontroleerd
                                    </div>
                                    <div class="h-1.5 w-full rounded-full bg-zinc-100 overflow-hidden">
                                        <div class="h-full rounded-full {{ $confirmedCount === $totalEl && $totalEl > 0 ? 'bg-gcn-green-dark' : 'bg-amber-500' }}" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <div class="text-zinc-500">{{ $mat['label'] }}</div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="font-bold text-zinc-950 tabular-nums">
                                    € {{ number_format((float) ($v?->total_incl_vat ?? 0), 2, ',', '.') }}
                                </div>
                                <a href="{{ route('projects.show', $project) }}" class="text-xs font-semibold text-gcn-green-darker hover:underline mt-1 inline-block">
                                    Beheren →
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
