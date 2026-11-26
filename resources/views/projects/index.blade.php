@extends('layouts.app')

@section('title', 'Calculatie & Opname')
@section('header', 'Calculatie & Opname')

@section('content')
<div class="space-y-6" x-data="{ showNewModal: false, searchQuery: '' }">
    {{-- Filter- en actiebalk met Apple Segmented Control en direct zoeken --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <div class="apple-segment">
                <a href="{{ route('projects.index') }}"
                   class="apple-segment-item {{ ! $statusFilter ? 'apple-segment-item-active' : '' }}">
                    Alle
                </a>
                @foreach(['calculatie' => 'Calculatie', 'werkvoorbereiding' => 'Werkvoorbereiding', 'besteld' => 'Besteld', 'in_uitvoering' => 'Uitvoering', 'gereed' => 'Gereed'] as $key => $label)
                    <a href="{{ route('projects.index', ['status' => $key]) }}"
                       class="apple-segment-item {{ $statusFilter === $key ? 'apple-segment-item-active' : '' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
            <input type="search" x-model="searchQuery" placeholder="Snel filteren op klant, plaats of nr..."
                   class="text-xs px-3 py-1.5 w-56 border border-gcn-border">
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('settings.export-csv') }}" class="btn-apple-secondary px-3.5 py-2 text-xs">
                Export CSV
            </a>
            <button @click="showNewModal = !showNewModal" class="btn-apple-primary px-4 py-2 text-xs">
                <span x-text="showNewModal ? 'Sluiten' : '+ Nieuwe calculatie & opname'"></span>
            </button>
        </div>
    </div>

    {{-- Uitklapbaar formulier Nieuwe Calculatie & Opname (alle 9 velden uit §3) --}}
    <div x-show="showNewModal" x-cloak x-transition class="apple-card p-6 space-y-5 border-gcn-green-border">
        <div class="flex items-center justify-between pb-3 border-b border-gcn-border/80">
            <div>
                <h2 class="font-bold text-gcn-slate text-base">Nieuwe calculatie & projectopname (§3)</h2>
                <p class="text-xs text-gcn-muted mt-0.5">
                    Legt klant, adres, afstand, datum, calculatienummer, versie (v1), objecttype, windlastgebied en gebouwhoogte vast op actieve prijslijst <strong>{{ $priceLists->firstWhere('is_active', true)?->code }}</strong>.
                </p>
            </div>
            <button @click="showNewModal = false" class="text-xs px-2.5 py-1 rounded-lg bg-gcn-canvas text-gcn-muted hover:text-gcn-slate cursor-pointer">Sluiten ✕</button>
        </div>

        <form action="{{ route('projects.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Klant (Robaws relatie)</label>
                <select name="customer_id" required class="w-full border border-gcn-border px-3 py-2 text-sm">
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->city }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Projectomschrijving</label>
                <input type="text" name="title" required placeholder="Bijv. Vervangen voor- en achtergevel HR++ beglazing" class="w-full border border-gcn-border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Datum opname / calculatie</label>
                <input type="date" name="calculation_date" value="{{ now()->toDateString() }}" required class="w-full border border-gcn-border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Adres</label>
                <input type="text" name="site_address" required placeholder="Oosterstraat 42" class="w-full border border-gcn-border px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-gcn-muted mb-1">Postcode</label>
                    <input type="text" name="site_postal_code" required placeholder="9711 NV" class="w-full border border-gcn-border px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gcn-muted mb-1">Plaats</label>
                    <input type="text" name="site_city" required placeholder="Groningen" class="w-full border border-gcn-border px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Afstand (km enkel)</label>
                <input type="number" name="distance_km" value="22" min="0" required class="w-full border border-gcn-border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Objecttype (BTW-regel)</label>
                <select name="object_type" required class="w-full border border-gcn-border px-3 py-2 text-sm">
                    @foreach(\App\Models\Project::OBJECT_TYPES as $k => $lbl)
                        <option value="{{ $k }}">{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Windlastgebied</label>
                <select name="wind_zone" required class="w-full border border-gcn-border px-3 py-2 text-sm">
                    @foreach(\App\Models\Project::WIND_ZONES as $k => $lbl)
                        <option value="{{ $k }}" @selected($k === 'II')>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Gebouwhoogte (m)</label>
                <input type="number" step="0.1" name="building_height_m" value="6.5" min="1" required class="w-full border border-gcn-border px-3 py-2 text-sm">
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-gcn-muted mb-1">Bereikbaarheid & bijzonderheden</label>
                <input type="text" name="accessibility_notes" placeholder="Bijv. Voorgevel bereikbaar vanaf stoep; achtergevel rolsteiger nodig" class="w-full border border-gcn-border px-3 py-2 text-sm">
            </div>
            <div class="md:col-span-3 flex flex-wrap items-center justify-between gap-4 pt-3 border-t border-gcn-border">
                <div class="flex flex-wrap gap-4 text-xs text-gcn-slate-light">
                    <span class="text-gcn-muted font-medium">Benodigd materieel:</span>
                    @foreach(\App\Services\CalculationRuleEngine::EQUIPMENT_OPTIONS as $eqKey => $eqLabel)
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="required_equipment[]" value="{{ $eqKey }}" class="rounded border-gcn-border text-gcn-green-dark">
                            {{ $eqLabel }}
                        </label>
                    @endforeach
                </div>
                <button type="submit" class="btn-apple-primary px-5 py-2.5 text-sm">
                    Aanmaken & openen →
                </button>
            </div>
        </form>
    </div>

    {{-- Projectenlijst --}}
    <div class="apple-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-gcn-muted border-b border-gcn-border/80 bg-gcn-surface">
                    <tr>
                        <th class="px-6 py-3.5 font-medium">Calculatienr., Versie & Klant</th>
                        <th class="px-4 py-3.5 font-medium">Status</th>
                        <th class="px-4 py-3.5 font-medium">Oppervlakte</th>
                        <th class="px-4 py-3.5 font-medium">Bestelmaten & Materiaal</th>
                        <th class="px-6 py-3.5 font-medium text-right">Offerte incl. BTW</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gcn-border/65">
                    @foreach($projects as $project)
                        @php
                            $v = $project->versions->first();
                            $mat = $project->materialStatusSummary();
                            $confirmedCount = $project->elements->where('measurement_status', 'bestelmaat_gecontroleerd')->count();
                            $totalEl = $project->elements->count();
                            $pct = $totalEl > 0 ? round(($confirmedCount / $totalEl) * 100) : 0;
                            $searchStr = strtolower($project->calculation_number.' '.$project->title.' '.$project->customer->name.' '.$project->site_city);
                        @endphp
                        <tr x-show="!searchQuery || '{{ addslashes($searchStr) }}'.includes(searchQuery.toLowerCase())"
                            class="group hover:bg-gcn-surface/90 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('projects.show', $project) }}" class="font-bold text-gcn-slate group-hover:text-gcn-green-darker transition">
                                        {{ $project->calculation_number }}
                                    </a>
                                    <span class="px-2 py-0.5 rounded-md bg-gcn-canvas text-[11px] font-medium text-gcn-slate-light">v{{ $project->active_version_number }}</span>
                                    <span class="text-xs text-gcn-muted">• {{ $project->calculation_date->format('d-m-Y') }} • {{ $project->priceList->code }}</span>
                                </div>
                                <div class="text-sm font-medium text-gcn-slate mt-0.5">{{ $project->title }}</div>
                                <div class="text-xs text-gcn-muted mt-0.5">{{ $project->customer->name }} • {{ $project->site_address }}, {{ $project->site_city }} ({{ $project->distance_km }} km) • Windlast {{ $project->wind_zone }} ({{ $project->building_height_m }}m)</div>
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-gcn-canvas/80 border border-gcn-border text-gcn-slate">
                                    <span class="w-2 h-2 rounded-full {{ in_array($project->status, ['opdracht', 'in_uitvoering', 'gereed']) ? 'bg-gcn-green' : 'bg-gcn-ice' }}"></span>
                                    {{ $project->statusMeta()['label'] }}
                                </span>
                                @if($project->robaws_project_id)
                                    <div class="text-[11px] text-gcn-muted mt-1 font-mono">{{ $project->robaws_project_id }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-xs tabular-nums text-gcn-slate-light">
                                <div class="font-medium text-gcn-slate">{{ $project->elements->sum('quantity') }} ruiten ({{ number_format((float) ($v?->total_actual_m2 ?? $project->elements->sum('actual_area_m2')), 2, ',', '.') }} m² werk.)</div>
                                <div class="text-gcn-muted mt-0.5">{{ number_format((float) ($v?->total_billing_m2 ?? $project->elements->sum('billing_area_m2')), 2, ',', '.') }} m² factuur</div>
                            </td>
                            <td class="px-4 py-4 text-xs">
                                <div class="w-40 space-y-1">
                                    <div class="{{ $confirmedCount === $totalEl && $totalEl > 0 ? 'text-gcn-green-darker font-semibold' : 'text-amber-700 font-medium' }}">
                                        {{ $confirmedCount }}/{{ $totalEl }} bestelmaten gecontroleerd
                                    </div>
                                    <div class="h-1.5 w-full rounded-full bg-gcn-canvas overflow-hidden">
                                        <div class="h-full rounded-full {{ $confirmedCount === $totalEl && $totalEl > 0 ? 'bg-gcn-green-dark' : 'bg-amber-500' }}" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <div class="text-gcn-muted">{{ $mat['label'] }}</div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="font-bold text-gcn-slate tabular-nums">
                                    € {{ number_format((float) ($v?->total_incl_vat ?? 0), 2, ',', '.') }}
                                </div>
                                <a href="{{ route('projects.show', $project) }}" class="text-xs font-semibold text-gcn-green-darker hover:underline mt-1 inline-block">
                                    Dossier openen →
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
