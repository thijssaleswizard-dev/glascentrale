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
        ['label' => 'Uitvoering', 'count' => $pipelineCounts['planning_uitvoering'], 'href' => route('planning.index')],
        ['label' => 'Gereed', 'count' => $pipelineCounts['gereed'], 'href' => route('projects.index', ['status' => 'gereed'])],
    ];
@endphp

<div class="space-y-7" x-data="{ tab: 'actief' }">
    {{-- Rustige, lichte Overzichts- & Proceskaart --}}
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

            <div class="flex items-center gap-2.5">
                <a href="{{ route('planning.index') }}" class="fi-btn-secondary text-xs">
                    Planbord
                </a>
                <a href="{{ route('projects.index') }}" class="fi-btn-primary text-xs">
                    + Nieuwe calculatie
                </a>
            </div>
        </div>

        {{-- 5-Staps Procesbalk in rustige lichtgrijze tegels --}}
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

    {{-- 3 Rustige KPI Kaarten --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        {{-- Card 1: Lopende dossiers met subtiele ijsblauwe golf --}}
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

        {{-- Card 2: Bestelmaten met rustige voortgangsring --}}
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

        {{-- Card 3: Vandaag op locatie --}}
        <a href="{{ route('planning.index') }}" class="fi-section fi-section-interactive p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-xs font-medium text-gcn-muted">Vandaag ingepland</div>
                    <div class="font-display text-3xl font-bold text-gcn-ink mt-1 tabular-nums">{{ $todaySchedules->count() }} {{ $todaySchedules->count() === 1 ? 'ploeg' : 'ploegen' }}</div>
                </div>
                <span class="fi-badge fi-badge-success">Actief</span>
            </div>
            <div class="mt-3 flex items-center justify-between text-xs text-gcn-muted pt-2.5 border-t border-[#eef0f3]">
                <span>Gem. calculatie: {{ $avgCalcMinutes }} min</span>
                <span class="text-gcn-ink font-medium">Planbord →</span>
            </div>
        </a>
    </div>

    {{-- Main 2-Column Grid: Projecten + Vandaag --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 fi-section overflow-hidden">
            <div class="px-6 py-4 border-b border-[#e3e6ea] flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <h3 class="font-display text-base font-semibold text-gcn-ink">Projecten</h3>
                    <div class="fi-tabs">
                        <button type="button" @click="tab = 'actief'" :class="tab === 'actief' ? 'fi-tabs-item-active' : ''" class="fi-tabs-item !py-1 !px-2.5 !text-xs">Actief</button>
                        <button type="button" @click="tab = 'alle'" :class="tab === 'alle' ? 'fi-tabs-item-active' : ''" class="fi-tabs-item !py-1 !px-2.5 !text-xs">Alle ({{ $projects->count() }})</button>
                    </div>
                </div>
                <a href="{{ route('projects.index') }}" class="text-xs font-medium text-gcn-muted hover:text-gcn-ink">Alle projecten →</a>
            </div>

            <div class="divide-y divide-[#eef0f3]">
                @foreach($projects as $project)
                    @php
                        $v = $project->versions->first();
                        $pillClass = match($project->status) {
                            'gereed', 'in_uitvoering', 'opdracht' => 'fi-badge-success',
                            'werkvoorbereiding' => 'fi-badge-warning',
                            default => 'fi-badge-info',
                        };
                        $initials = collect(explode(' ', $project->customer->name))->filter()->take(2)->map(fn($w) => strtoupper(mb_substr($w, 0, 1)))->implode('');
                    @endphp
                    <a href="{{ route('projects.show', $project) }}"
                       x-show="tab === 'alle' || '{{ $project->status }}' !== 'gereed'"
                       class="px-6 py-3.5 flex items-center justify-between gap-4 hover:bg-[#fafbfc] transition group">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-[#f1f5f8] text-[#465a69] font-display text-xs font-semibold flex items-center justify-center shrink-0">
                                {{ $initials }}
                            </div>
                            <div class="min-w-0">
                                <div class="font-medium text-gcn-ink group-hover:text-[#2b9610] truncate transition">{{ $project->customer->name }}</div>
                                <div class="text-xs text-gcn-muted truncate">{{ $project->calculation_number }} · {{ $project->site_city }} · {{ $project->elements->sum('quantity') }} ruiten</div>
                            </div>
                        </div>

                        <div class="flex items-center gap-4 shrink-0">
                            <span class="fi-badge {{ $pillClass }}">{{ $project->statusMeta()['label'] }}</span>
                            <span class="font-display font-semibold text-sm text-gcn-ink tabular-nums w-20 text-right">
                                {{ $v ? '€ '.number_format((float) $v->total_incl_vat, 0, ',', '.') : '—' }}
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Right Column: Vandaag op locatie --}}
        <div class="fi-section p-6 flex flex-col justify-between space-y-5">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-display text-base font-semibold text-gcn-ink">Vandaag op locatie</h3>
                    <span class="w-2 h-2 rounded-full bg-[#3ec916]"></span>
                </div>

                <div class="space-y-3">
                    @forelse($todaySchedules as $sched)
                        <a href="{{ route('execution.index', ['project_id' => $sched->project_id]) }}"
                           class="block p-4 rounded-xl bg-[#f6f7f9] hover:bg-[#f1f5f8] border border-[#e3e6ea] transition">
                            <div class="flex items-center justify-between text-xs text-gcn-muted">
                                <span class="font-display font-semibold text-gcn-ink tabular-nums">{{ $sched->start_time }} – {{ $sched->end_time }}</span>
                                <span>{{ $sched->project->site_city }}</span>
                            </div>
                            <div class="font-medium text-sm text-gcn-ink mt-1">{{ $sched->project->customer->name }}</div>
                            <div class="text-xs text-gcn-muted mt-0.5">{{ $sched->project->site_address }}</div>
                        </a>
                    @empty
                        <div class="py-8 text-center text-xs text-gcn-muted">Geen ritten vandaag.</div>
                    @endforelse
                </div>
            </div>

            <a href="{{ route('execution.index') }}" class="fi-btn-secondary w-full text-xs">
                Buitendienst openen →
            </a>
        </div>
    </div>
</div>
@endsection
