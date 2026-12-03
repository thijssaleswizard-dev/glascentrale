@extends('layouts.app')

@section('title', 'Projecten')
@section('header', 'Projecten')

@section('content')
@php
    $allProjectIds = $projects->pluck('id')->map(fn($id) => (string) $id)->values()->all();
    $portfolioSum = $projects->sum(fn($p) => (float) ($p->versions->first()?->total_incl_vat ?? 0));
@endphp

<div class="space-y-6"
     x-data="{
         showNew: false,
         showAiScan: false,
         q: '',
         selected: [],
         allIds: @js($allProjectIds),
         toggleAll(e) {
             this.selected = e.target.checked ? [...this.allIds] : [];
         }
     }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="fi-tabs">
            <a href="{{ route('projects.index') }}" class="fi-tabs-item {{ ! $statusFilter ? 'fi-tabs-item-active' : '' }}">Alle</a>
            @foreach(['aanvraag' => 'Aanvraag', 'calculatie' => 'Calculatie', 'werkvoorbereiding' => 'Werkvoorb.', 'besteld' => 'Besteld', 'in_uitvoering' => 'Uitvoering', 'gereed' => 'Gereed'] as $key => $label)
                <a href="{{ route('projects.index', ['status' => $key]) }}" class="fi-tabs-item {{ $statusFilter === $key ? 'fi-tabs-item-active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>

        <div class="flex items-center gap-2.5">
            <button type="button" @click="showAiScan = !showAiScan; if(showAiScan) showNew = false" class="fi-btn-secondary text-xs">
                <span x-text="showAiScan ? 'Sluit e-mailscanner' : 'E-mail inlezen (AI)'"></span>
            </button>
            <button type="button" @click="showNew = !showNew; if(showNew) showAiScan = false" class="fi-btn-primary text-xs">
                <span x-text="showNew ? 'Sluiten' : '+ Nieuw project'"></span>
            </button>
        </div>
    </div>

    {{-- Uitklapbaar E-mail Inlezen Formulier (alleen zichtbaar na klik) --}}
    @include('projects.partials.ai-inquiry-panel')

    {{-- Uitklapbaar Nieuw Project Formulier --}}
    <div x-show="showNew" x-cloak x-transition class="fi-section p-6">
        <h2 class="font-display text-base font-semibold text-gcn-ink mb-4">Nieuwe opname &amp; calculatie</h2>
        <form action="{{ route('projects.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gcn-muted mb-1">Klant</label>
                <select name="customer_id" required class="w-full px-3 py-2">
                    @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ $c->city }})</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gcn-muted mb-1">Projectomschrijving</label>
                <input type="text" name="title" required placeholder="Bijv. HR++ voor- en achtergevel" class="w-full px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gcn-muted mb-1">Opnamedatum</label>
                <input type="date" name="calculation_date" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gcn-muted mb-1">Adres</label>
                <input type="text" name="site_address" required placeholder="Straat & huisnr." class="w-full px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gcn-muted mb-1">Postcode</label>
                    <input type="text" name="site_postal_code" required placeholder="9711 NV" class="w-full px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gcn-muted mb-1">Plaats</label>
                    <input type="text" name="site_city" required placeholder="Groningen" class="w-full px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-gcn-muted mb-1">Afstand (km)</label>
                    <input type="number" name="distance_km" value="22" min="0" required class="w-full px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gcn-muted mb-1">Hoogte (m)</label>
                    <input type="number" step="0.1" name="building_height_m" value="6.5" min="1" required class="w-full px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gcn-muted mb-1">Objecttype (BTW)</label>
                <select name="object_type" required class="w-full px-3 py-2">
                    @foreach(\App\Models\Project::OBJECT_TYPES as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gcn-muted mb-1">Windlastgebied</label>
                <select name="wind_zone" required class="w-full px-3 py-2">
                    @foreach(\App\Models\Project::WIND_ZONES as $k => $lbl)<option value="{{ $k }}" @selected($k === 'II')>{{ $lbl }}</option>@endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="fi-btn-primary w-full text-xs">Project starten →</button>
            </div>
        </form>
    </div>

    {{-- Filament Resource Table: Projectdossiers --}}
    <div class="fi-ta">
        <div class="fi-ta-header">
            <div class="flex items-center gap-2.5">
                <h2 class="font-display font-semibold text-base text-gcn-ink">Projectdossiers</h2>
                <span class="fi-badge fi-badge-gray tabular-nums">{{ $projects->count() }}</span>
            </div>

            <div class="fi-ta-search-wrap">
                <svg class="fi-ta-search-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="search" x-model="q" placeholder="Zoek op nummer, klant of plaats..." class="fi-ta-search-input w-60 sm:w-72">
            </div>
        </div>

        <div x-show="selected.length > 0" x-cloak class="fi-ta-selection-bar">
            <span x-text="selected.length + ' dossier(s) geselecteerd'"></span>
            <button type="button" @click="selected = []" class="underline cursor-pointer">Deselecteren</button>
        </div>

        <div class="overflow-x-auto">
            <table class="fi-ta-table">
                <thead class="fi-ta-thead">
                    <tr>
                        <th class="fi-ta-th w-10">
                            <input type="checkbox" class="fi-checkbox" @change="toggleAll($event)" :checked="selected.length > 0 && selected.length === allIds.length" aria-label="Selecteer alles">
                        </th>
                        <th class="fi-ta-th">Dossiernr.</th>
                        <th class="fi-ta-th">Klant</th>
                        <th class="fi-ta-th">Omschrijving &amp; Plaats</th>
                        <th class="fi-ta-th">Omvang</th>
                        <th class="fi-ta-th">Bestelmaten</th>
                        <th class="fi-ta-th">Status</th>
                        <th class="fi-ta-th text-right">Offerte incl.</th>
                        <th class="fi-ta-th text-right">Acties</th>
                    </tr>
                </thead>
                <tbody class="fi-ta-tbody">
                    @foreach($projects as $project)
                        @php
                            $v = $project->versions->first();
                            $elTotal = $project->elements->count();
                            $elOk = $project->elements->where('measurement_status', 'bestelmaat_gecontroleerd')->count();
                            $pct = $elTotal > 0 ? round(($elOk / $elTotal) * 100) : 0;
                            $matReady = $project->materialStatusSummary()['ready'];
                            $hasPendingAi = $project->relationLoaded('aiExtractions') && $project->aiExtractions->where('status', 'te_beoordelen')->isNotEmpty();
                            $pillClass = match($project->status) {
                                'gereed', 'in_uitvoering', 'opdracht' => 'fi-badge-success',
                                'werkvoorbereiding', 'aanvraag' => 'fi-badge-warning',
                                default => 'fi-badge-info',
                            };
                            [$nextLabel, $nextTab] = match(true) {
                                $project->status === 'aanvraag' => ['Voorstel controleren →', 'calculatie'],
                                $project->status === 'gereed' => ['Nacalculatie', 'uitvoering'],
                                in_array($project->status, ['ingepland', 'in_uitvoering']) => ['Uitvoering →', 'uitvoering'],
                                $project->status === 'besteld' && $matReady => ['Inplannen →', 'planning'],
                                $project->status === 'besteld' => ['Levering →', 'bestellingen'],
                                in_array($project->status, ['opdracht', 'werkvoorbereiding']) && $pct < 100 => ['Maten →', 'werkvoorbereiding'],
                                in_array($project->status, ['opdracht', 'werkvoorbereiding']) => ['Bestellen →', 'bestellingen'],
                                default => ['Calculatie →', 'calculatie'],
                            };
                            $rowQ = strtolower($project->calculation_number.' '.$project->customer->name.' '.$project->title.' '.$project->site_city);
                        @endphp
                        <tr x-show="!q || '{{ addslashes($rowQ) }}'.includes(q.toLowerCase())"
                            :class="selected.includes('{{ $project->id }}') ? 'fi-ta-tr fi-ta-tr-selected' : 'fi-ta-tr'">
                            <td class="fi-ta-td">
                                <input type="checkbox" class="fi-checkbox" value="{{ $project->id }}" x-model="selected" aria-label="Selecteer {{ $project->calculation_number }}">
                            </td>
                            <td class="fi-ta-td">
                                <a href="{{ route('projects.show', $project) }}" class="fi-ta-code hover:border-[#89a8ba]">
                                    {{ $project->calculation_number }}
                                </a>
                            </td>
                            <td class="fi-ta-td font-semibold text-gcn-ink whitespace-nowrap">
                                <a href="{{ route('projects.show', $project) }}" class="hover:text-[#2b9610] transition">
                                    {{ $project->customer->name }}
                                </a>
                            </td>
                            <td class="fi-ta-td">
                                <div class="text-gcn-ink truncate max-w-[230px]">{{ $project->title }}</div>
                                <div class="text-xs text-gcn-muted">{{ $project->site_city }}</div>
                            </td>
                            <td class="fi-ta-td text-xs tabular-nums whitespace-nowrap">
                                <span class="font-medium text-gcn-ink">{{ $project->elements->sum('quantity') }} ruiten</span>
                                <div class="text-gcn-muted">{{ number_format((float) ($v?->total_billing_m2 ?? $project->elements->sum('billing_area_m2')), 2, ',', '.') }} m²</div>
                            </td>
                            <td class="fi-ta-td whitespace-nowrap">
                                <div class="w-24 space-y-1">
                                    <div class="h-1.5 w-full rounded-full bg-[#eef0f3] overflow-hidden">
                                        <div class="h-full rounded-full {{ $pct === 100 ? 'bg-[#2b9610]' : 'bg-[#89a8ba]' }}" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <div class="text-[11px] text-gcn-muted tabular-nums">{{ $elOk }}/{{ $elTotal }} gereed</div>
                                </div>
                            </td>
                            <td class="fi-ta-td whitespace-nowrap">
                                <span class="fi-badge {{ $pillClass }}">{{ $project->statusMeta()['label'] }}</span>
                                @if($hasPendingAi)
                                    <span class="fi-badge fi-badge-info ml-1">AI voorstel</span>
                                @endif
                            </td>
                            <td class="fi-ta-td text-right font-display font-semibold text-gcn-ink tabular-nums whitespace-nowrap">
                                {{ $v ? '€ '.number_format((float) $v->total_incl_vat, 0, ',', '.') : '—' }}
                            </td>
                            <td class="fi-ta-td text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-3">
                                    <a href="{{ route('projects.show', ['project' => $project, 'tab' => $nextTab]) }}" class="fi-ta-action">{{ $nextLabel }}</a>
                                    <a href="{{ route('projects.print-offer', $project) }}" target="_blank" class="fi-ta-action-muted">PDF</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="fi-ta-footer">
            <span>Toont {{ $projects->count() }} {{ $projects->count() === 1 ? 'record' : 'records' }}</span>
            <span class="tabular-nums">Totaal incl. BTW: <strong class="text-gcn-ink">€ {{ number_format($portfolioSum, 0, ',', '.') }}</strong></span>
        </div>
    </div>
</div>
@endsection
