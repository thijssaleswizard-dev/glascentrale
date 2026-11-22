@extends('layouts.app')

@section('title', 'Calculatie & Opname')
@section('header', 'Calculatie & Opname')

@section('content')
<div class="space-y-6" x-data="{ showNewModal: false }">
    {{-- Filter- en actiebalk --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-1 bg-white p-1 rounded-xl border border-gcn-border">
            <a href="{{ route('projects.index') }}"
               class="px-3 py-1.5 rounded-lg text-xs font-medium transition {{ ! $statusFilter ? 'bg-gcn-slate text-white' : 'text-gcn-slate-light hover:bg-gcn-canvas' }}">
                Alle
            </a>
            @foreach(['calculatie' => 'Calculatie', 'werkvoorbereiding' => 'Werkvoorbereiding', 'besteld' => 'Besteld', 'in_uitvoering' => 'Uitvoering', 'gereed' => 'Gereed'] as $key => $label)
                <a href="{{ route('projects.index', ['status' => $key]) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-medium transition {{ $statusFilter === $key ? 'bg-gcn-green-soft text-gcn-green-darker font-semibold' : 'text-gcn-slate-light hover:bg-gcn-canvas' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ route('settings.export-csv') }}" class="px-3.5 py-2 rounded-lg text-xs font-medium bg-white border border-gcn-border text-gcn-slate hover:bg-gcn-canvas">
                Export CSV
            </a>
            <button @click="showNewModal = !showNewModal" class="px-4 py-2 rounded-lg text-xs font-semibold bg-gcn-green-dark text-white hover:bg-gcn-green-darker cursor-pointer">
                + Nieuwe calculatie & opname
            </button>
        </div>
    </div>

    {{-- Uitklapbaar formulier Nieuwe Calculatie & Opname (alle 9 velden uit §3) --}}
    <div x-show="showNewModal" x-cloak class="bg-white rounded-xl border border-gcn-border p-6 space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-gcn-slate">Nieuwe calculatie & projectopname (§3)</h2>
                <p class="text-xs text-gcn-muted mt-0.5">
                    Legt klant, adres, afstand, datum, calculatienummer, versie (v1), objecttype, windlastgebied en gebouwhoogte vast op actieve prijslijst {{ $priceLists->firstWhere('is_active', true)?->code }}.
                </p>
            </div>
            <button @click="showNewModal = false" class="text-xs text-gcn-muted hover:text-gcn-slate cursor-pointer">Sluiten</button>
        </div>

        <form action="{{ route('projects.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Klant (Robaws relatie)</label>
                <select name="customer_id" required class="w-full rounded-lg border border-gcn-border px-3 py-2 text-sm">
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->city }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Projectomschrijving</label>
                <input type="text" name="title" required placeholder="Bijv. Vervangen voor- en achtergevel HR++ beglazing" class="w-full rounded-lg border border-gcn-border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Datum opname / calculatie</label>
                <input type="date" name="calculation_date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-gcn-border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Adres</label>
                <input type="text" name="site_address" required placeholder="Oosterstraat 42" class="w-full rounded-lg border border-gcn-border px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-gcn-muted mb-1">Postcode</label>
                    <input type="text" name="site_postal_code" required placeholder="9711 NV" class="w-full rounded-lg border border-gcn-border px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gcn-muted mb-1">Plaats</label>
                    <input type="text" name="site_city" required placeholder="Groningen" class="w-full rounded-lg border border-gcn-border px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Afstand (km enkel)</label>
                <input type="number" name="distance_km" value="22" min="0" required class="w-full rounded-lg border border-gcn-border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Objecttype (BTW-regel)</label>
                <select name="object_type" required class="w-full rounded-lg border border-gcn-border px-3 py-2 text-sm">
                    @foreach(\App\Models\Project::OBJECT_TYPES as $k => $lbl)
                        <option value="{{ $k }}">{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Windlastgebied</label>
                <select name="wind_zone" required class="w-full rounded-lg border border-gcn-border px-3 py-2 text-sm">
                    @foreach(\App\Models\Project::WIND_ZONES as $k => $lbl)
                        <option value="{{ $k }}" @selected($k === 'II')>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gcn-muted mb-1">Gebouwhoogte (m)</label>
                <input type="number" step="0.1" name="building_height_m" value="6.5" min="1" required class="w-full rounded-lg border border-gcn-border px-3 py-2 text-sm">
            </div>
            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-gcn-muted mb-1">Bereikbaarheid & bijzonderheden</label>
                <input type="text" name="accessibility_notes" placeholder="Bijv. Voorgevel bereikbaar vanaf stoep; achtergevel rolsteiger nodig" class="w-full rounded-lg border border-gcn-border px-3 py-2 text-sm">
            </div>
            <div class="md:col-span-3 flex flex-wrap items-center justify-between gap-4 pt-3 border-t border-gcn-border">
                <div class="flex flex-wrap gap-4 text-xs text-gcn-slate-light">
                    <span class="text-gcn-muted font-medium">Benodigd materieel:</span>
                    @foreach(\App\Services\CalculationRuleEngine::EQUIPMENT_OPTIONS as $eqKey => $eqLabel)
                        <label class="inline-flex items-center gap-1.5">
                            <input type="checkbox" name="required_equipment[]" value="{{ $eqKey }}" class="rounded border-gcn-border text-gcn-green-dark">
                            {{ $eqLabel }}
                        </label>
                    @endforeach
                </div>
                <button type="submit" class="px-5 py-2 rounded-lg bg-gcn-green-dark text-white font-semibold text-sm hover:bg-gcn-green-darker cursor-pointer">
                    Aanmaken & openen
                </button>
            </div>
        </form>
    </div>

    {{-- Projectenlijst --}}
    <div class="bg-white rounded-xl border border-gcn-border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-gcn-muted border-b border-gcn-border bg-gcn-canvas/50">
                    <tr>
                        <th class="px-6 py-3.5 font-medium">Calculatienr., Versie & Klant</th>
                        <th class="px-4 py-3.5 font-medium">Status</th>
                        <th class="px-4 py-3.5 font-medium">Oppervlakte</th>
                        <th class="px-4 py-3.5 font-medium">Bestelmaten & Materiaal</th>
                        <th class="px-6 py-3.5 font-medium text-right">Offerte incl. BTW</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gcn-border">
                    @foreach($projects as $project)
                        @php
                            $v = $project->versions->first();
                            $mat = $project->materialStatusSummary();
                            $confirmedCount = $project->elements->where('measurement_status', 'bestelmaat_gecontroleerd')->count();
                        @endphp
                        <tr class="hover:bg-gcn-canvas/50 transition">
                            <td class="px-6 py-4">
                                <a href="{{ route('projects.show', $project) }}" class="font-semibold text-gcn-slate hover:text-gcn-green-darker">
                                    {{ $project->calculation_number }}
                                </a>
                                <span class="text-xs text-gcn-muted ml-1.5">v{{ $project->active_version_number }} • {{ $project->calculation_date->format('d-m-Y') }} • {{ $project->priceList->code }}</span>
                                <div class="text-sm text-gcn-slate mt-0.5">{{ $project->title }}</div>
                                <div class="text-xs text-gcn-muted mt-0.5">{{ $project->customer->name }} • {{ $project->site_address }}, {{ $project->site_city }} ({{ $project->distance_km }} km) • Windlast {{ $project->wind_zone }} ({{ $project->building_height_m }}m)</div>
                            </td>
                            <td class="px-4 py-4">
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-gcn-slate">
                                    <span class="w-2 h-2 rounded-full {{ in_array($project->status, ['opdracht', 'in_uitvoering', 'gereed']) ? 'bg-gcn-green' : 'bg-gcn-ice' }}"></span>
                                    {{ $project->statusMeta()['label'] }}
                                </span>
                                @if($project->robaws_project_id)
                                    <div class="text-[11px] text-gcn-muted mt-1">{{ $project->robaws_project_id }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-xs tabular-nums text-gcn-slate-light">
                                <div>{{ $project->elements->sum('quantity') }} ruiten ({{ number_format((float) ($v?->total_actual_m2 ?? $project->elements->sum('actual_area_m2')), 2, ',', '.') }} m² werk.)</div>
                                <div class="text-gcn-muted">{{ number_format((float) ($v?->total_billing_m2 ?? $project->elements->sum('billing_area_m2')), 2, ',', '.') }} m² factuur</div>
                            </td>
                            <td class="px-4 py-4 text-xs">
                                <div class="{{ $confirmedCount === $project->elements->count() && $project->elements->count() > 0 ? 'text-gcn-green-darker font-medium' : 'text-amber-700' }}">
                                    {{ $confirmedCount }}/{{ $project->elements->count() }} bestelmaten gecontroleerd
                                </div>
                                <div class="text-gcn-muted mt-0.5">{{ $mat['label'] }}</div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="font-semibold text-gcn-slate tabular-nums">
                                    € {{ number_format((float) ($v?->total_incl_vat ?? 0), 2, ',', '.') }}
                                </div>
                                <a href="{{ route('projects.show', $project) }}" class="text-xs font-medium text-gcn-green-darker hover:underline mt-0.5 inline-block">
                                    Openen →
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
