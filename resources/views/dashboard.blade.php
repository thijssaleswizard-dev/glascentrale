@extends('layouts.app')

@section('title', 'Dashboard — Glas Centrale Noord')
@section('header', 'Dashboard')

@section('content')
@php
    $currentUser = $activeUser ?? \App\Support\RoleContext::currentUser();
    $activeProjects = $projects->where('status', '!=', 'gereed');
    $portfolioValue = $activeProjects->sum(fn($p) => (float) ($p->versions->first()?->total_incl_vat ?? 0));
    $totalElements = $projects->flatMap->elements->count();
    $confirmedElements = $projects->flatMap->elements->where('measurement_status', 'bestelmaat_gecontroleerd')->count();
    $confirmedPct = $totalElements > 0 ? (int) round(($confirmedElements / $totalElements) * 100) : 100;
    $ringCircumference = 138.2;
    $ringOffset = round($ringCircumference * (1 - ($confirmedPct / 100)), 1);

    $stages = [
        ['label' => 'Calculatie', 'count' => $pipelineCounts['aanvraag_calculatie'], 'href' => route('projects.index', ['status' => 'calculatie'])],
        ['label' => 'Werkvoorb.', 'count' => $pipelineCounts['werkvoorbereiding'], 'href' => route('orders.index')],
        ['label' => 'Besteld', 'count' => $pipelineCounts['besteld'], 'href' => route('orders.index')],
        ['label' => 'Planning & Uitv.', 'count' => $pipelineCounts['planning_uitvoering'], 'href' => route('planning.index')],
        ['label' => 'Gereed', 'count' => $pipelineCounts['gereed'], 'href' => route('projects.index', ['status' => 'gereed'])],
    ];
@endphp

<div class="space-y-7" x-data="{ tab: 'actief', dq: '', showAiScan: false }">
    {{-- Rustige Overzichts- & Procesketenkaart --}}
    <div class="fi-section p-6 lg:p-7">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <div class="text-xs font-medium text-gcn-muted">
                    {{ $currentUser->name }} · {{ now()->translatedFormat('l j F') }}
                </div>
                <div class="font-display text-2xl lg:text-[26px] font-bold text-gcn-ink mt-1">
                    € {{ number_format($portfolioValue, 0, ',', '.') }} <span class="text-gcn-muted font-normal text-base">onderhanden werk</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" @click="showAiScan = !showAiScan" class="fi-btn-secondary text-xs">
                    <span x-text="showAiScan ? 'Sluit scanner' : 'Aanvraag scannen (AI)'"></span>
                </button>
                <a href="{{ route('projects.index') }}" class="fi-btn-primary text-xs">
                    + Nieuwe calculatie
                </a>
            </div>
        </div>

        {{-- 5-Staps Ketenbalk --}}
        <div class="mt-6 pt-5 border-t border-[#e3e6ea] grid grid-cols-2 sm:grid-cols-5 gap-2.5">
            @foreach($stages as $idx => $st)
                <a href="{{ $st['href'] }}"
                   class="group px-4 py-3 rounded-xl bg-[#f6f7f9] hover:bg-[#eef4f7] border border-transparent hover:border-[#c5d3dc] flex items-center justify-between transition">
                    <span class="text-xs font-medium text-gcn-slate-light group-hover:text-gcn-ink truncate">
                        <span class="text-gcn-muted mr-1">{{ $idx + 1 }}.</span>{{ $st['label'] }}
                    </span>
                    <span class="font-display text-base font-semibold text-gcn-ink tabular-nums">{{ $st['count'] }}</span>
                </a>
            @endforeach
        </div>
    </div>

    {{-- Uitklapbaar E-mail Inlezen Formulier (alleen zichtbaar na klik) --}}
    @include('projects.partials.ai-inquiry-panel')

    @if(isset($failedSyncLogs) && $failedSyncLogs->isNotEmpty())
        <div class="fi-section px-5 py-3.5 bg-[#fcf4e3] border-amber-200 flex flex-wrap items-center justify-between gap-3 text-xs">
            <span class="text-[#7c4d12]">
                <strong>Robaws achtergrond-sync:</strong> {{ $failedSyncLogs->count() }} wachtrij-item(s) wacht op herverwerking (geen dubbele records).
            </span>
            <form action="{{ route('robaws.retry', $failedSyncLogs->first()) }}" method="POST" data-sync>
                @csrf
                <button type="submit" class="fi-btn-dark text-xs !min-h-[32px] !py-1 !px-3">Direct herverwerken</button>
            </form>
        </div>
    @endif

    {{-- 3 Rustige KPI Kaarten --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <a href="{{ route('projects.index') }}" class="fi-section fi-section-interactive overflow-hidden flex flex-col justify-between">
            <div class="p-5 pb-2 flex items-start justify-between">
                <div>
                    <div class="text-xs font-medium text-gcn-muted">Lopende dossiers</div>
                    <div class="font-display text-3xl font-bold text-gcn-ink mt-1 tabular-nums">{{ $activeProjects->count() }}</div>
                </div>
                <span class="fi-badge fi-badge-info">{{ number_format((float) $projects->flatMap->elements->sum('billing_area_m2'), 1, ',', '.') }} m²</span>
            </div>
            <svg class="w-full h-10 -mb-px" viewBox="0 0 240 40" preserveAspectRatio="none">
                <defs>
                    <linearGradient id="kpiIce" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#afc5d2" stop-opacity="0.28"/>
                        <stop offset="100%" stop-color="#afc5d2" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <path d="M0,32 C45,28 70,18 110,22 C150,26 185,12 240,14 L240,40 L0,40 Z" fill="url(#kpiIce)"/>
                <path d="M0,32 C45,28 70,18 110,22 C150,26 185,12 240,14" fill="none" stroke="#89a8ba" stroke-width="1.75"/>
            </svg>
        </a>

        <a href="{{ route('orders.index') }}" class="fi-section fi-section-interactive p-5 flex items-center justify-between gap-4">
            <div>
                <div class="text-xs font-medium text-gcn-muted">Bestelmaten controle</div>
                <div class="font-display text-3xl font-bold text-gcn-ink mt-1 tabular-nums">
                    {{ $openMeasurementsCount > 0 ? $openMeasurementsCount.' open' : '100%' }}
                </div>
                <div class="text-xs text-gcn-muted mt-1">{{ $confirmedElements }} van {{ $totalElements }} gecontroleerd</div>
            </div>
            <div class="relative w-13 h-13 shrink-0 flex items-center justify-center">
                <svg class="w-13 h-13 -rotate-90" viewBox="0 0 52 52">
                    <circle cx="26" cy="26" r="22" fill="none" stroke="#eef0f3" stroke-width="4.5"/>
                    <circle cx="26" cy="26" r="22" fill="none" stroke="{{ $openMeasurementsCount > 0 ? '#89a8ba' : '#2b9610' }}"
                            stroke-width="4.5" stroke-linecap="round"
                            stroke-dasharray="{{ $ringCircumference }}" stroke-dashoffset="{{ $ringOffset }}"/>
                </svg>
                <span class="absolute font-display text-[11px] font-semibold text-gcn-ink">{{ $confirmedPct }}%</span>
            </div>
        </a>

        <a href="{{ route('planning.index') }}" class="fi-section fi-section-interactive p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-xs font-medium text-gcn-muted">Vandaag ingepland</div>
                    <div class="font-display text-3xl font-bold text-gcn-ink mt-1 tabular-nums">{{ $todaySchedules->count() }} {{ $todaySchedules->count() === 1 ? 'ploeg' : 'ploegen' }}</div>
                </div>
                <span class="fi-badge fi-badge-success">Synchroon</span>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs text-gcn-muted pt-2.5 border-t border-[#eef0f3]">
                <span>Gem. calculatie: {{ $avgCalcMinutes }} min ({{ $timeSavedPct }}% sneller)</span>
                <span class="text-gcn-ink font-medium">Planbord →</span>
            </div>
        </a>
    </div>

    {{-- Main 2-Column Grid: Filament Dossiertabel + Vandaag Tabel --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 fi-ta">
            <div class="fi-ta-header">
                <div class="flex items-center gap-3">
                    <h3 class="font-display text-base font-semibold text-gcn-ink">Dossiers</h3>
                    <div class="fi-tabs">
                        <button type="button" @click="tab = 'actief'" :class="tab === 'actief' ? 'fi-tabs-item-active' : ''" class="fi-tabs-item !py-1 !px-2.5 !text-xs">Actief ({{ $activeProjects->count() }})</button>
                        <button type="button" @click="tab = 'alle'" :class="tab === 'alle' ? 'fi-tabs-item-active' : ''" class="fi-tabs-item !py-1 !px-2.5 !text-xs">Alle ({{ $projects->count() }})</button>
                    </div>
                </div>

                <div class="fi-ta-search-wrap">
                    <svg class="fi-ta-search-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="search" x-model="dq" placeholder="Filter dossiers..." class="fi-ta-search-input w-44 sm:w-52">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="fi-ta-table">
                    <thead class="fi-ta-thead">
                        <tr>
                            <th class="fi-ta-th">Nummer</th>
                            <th class="fi-ta-th">Klant &amp; Plaats</th>
                            <th class="fi-ta-th">Ruiten</th>
                            <th class="fi-ta-th">Status</th>
                            <th class="fi-ta-th text-right">Offerte incl.</th>
                            <th class="fi-ta-th text-right">Actie</th>
                        </tr>
                    </thead>
                    <tbody class="fi-ta-tbody">
                        @foreach($projects as $project)
                            @php
                                $v = $project->versions->first();
                                $hasPendingAi = $project->relationLoaded('aiExtractions') && $project->aiExtractions->where('status', 'te_beoordelen')->isNotEmpty();
                                $pillClass = match($project->status) {
                                    'gereed', 'in_uitvoering', 'opdracht' => 'fi-badge-success',
                                    'werkvoorbereiding', 'aanvraag' => 'fi-badge-warning',
                                    default => 'fi-badge-info',
                                };
                                $searchKey = strtolower($project->calculation_number.' '.$project->customer->name.' '.$project->site_city);
                            @endphp
                            <tr x-show="(tab === 'alle' || '{{ $project->status }}' !== 'gereed') && (!dq || '{{ addslashes($searchKey) }}'.includes(dq.toLowerCase()))"
                                class="fi-ta-tr">
                                <td class="fi-ta-td">
                                    <a href="{{ route('projects.show', $project) }}" class="fi-ta-code hover:border-[#89a8ba]">
                                        {{ $project->calculation_number }}
                                    </a>
                                </td>
                                <td class="fi-ta-td">
                                    <a href="{{ route('projects.show', $project) }}" class="font-semibold text-gcn-ink hover:text-[#2b9610] transition">
                                        {{ $project->customer->name }}
                                    </a>
                                    <div class="text-xs text-gcn-muted">{{ $project->site_city }}</div>
                                </td>
                                <td class="fi-ta-td text-xs tabular-nums whitespace-nowrap">
                                    {{ $project->elements->sum('quantity') }} st.
                                </td>
                                <td class="fi-ta-td whitespace-nowrap">
                                    <span class="fi-badge {{ $pillClass }}">{{ $project->statusMeta()['label'] }}</span>
                                    @if($hasPendingAi)
                                        <span class="fi-badge fi-badge-info ml-1">AI</span>
                                    @endif
                                </td>
                                <td class="fi-ta-td text-right font-display font-semibold text-gcn-ink tabular-nums whitespace-nowrap">
                                    {{ $v ? '€ '.number_format((float) $v->total_incl_vat, 0, ',', '.') : '—' }}
                                </td>
                                <td class="fi-ta-td text-right whitespace-nowrap">
                                    <a href="{{ route('projects.show', $project) }}" class="fi-ta-action">Openen →</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="fi-ta-footer">
                <span>Klik op een dossier voor de volledige procesketen</span>
                <a href="{{ route('projects.index') }}" class="fi-ta-action-muted">Volledige tabel →</a>
            </div>
        </div>

        {{-- Right Column: Vandaag op locatie als compacte Filament Tabel --}}
        <div class="fi-ta">
            <div class="fi-ta-header">
                <div class="flex items-center gap-2">
                    <h3 class="font-display text-base font-semibold text-gcn-ink">Vandaag op locatie</h3>
                    <span class="w-2 h-2 rounded-full bg-[#3ec916]"></span>
                </div>
            </div>

            @if($todaySchedules->isEmpty())
                <div class="p-8 text-center text-xs text-gcn-muted">Geen ritten vandaag.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="fi-ta-table">
                        <thead class="fi-ta-thead">
                            <tr>
                                <th class="fi-ta-th">Tijd</th>
                                <th class="fi-ta-th">Klant &amp; Plaats</th>
                                <th class="fi-ta-th text-right">App</th>
                            </tr>
                        </thead>
                        <tbody class="fi-ta-tbody">
                            @foreach($todaySchedules as $sched)
                                <tr class="fi-ta-tr">
                                    <td class="fi-ta-td text-xs font-display font-semibold tabular-nums whitespace-nowrap">
                                        {{ $sched->start_time }}
                                    </td>
                                    <td class="fi-ta-td">
                                        <div class="font-medium text-gcn-ink text-xs">{{ $sched->project->customer->name }}</div>
                                        <div class="text-[11px] text-gcn-muted">{{ $sched->project->site_city }}</div>
                                    </td>
                                    <td class="fi-ta-td text-right">
                                        <a href="{{ route('execution.index', ['project_id' => $sched->project_id]) }}" class="fi-ta-action">Open →</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="fi-ta-footer">
                <span>Buitendienst weergave</span>
                <a href="{{ route('execution.index') }}" class="fi-ta-action-muted">Alle werkpakketten →</a>
            </div>
        </div>
    </div>
</div>
@endsection
