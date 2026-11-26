@extends('layouts.app')

@section('title', 'Dashboard — Glas Centrale Noord')
@section('header', 'Dashboard')

@section('content')
@php $currentUser = $activeUser ?? \App\Support\RoleContext::currentUser(); @endphp
<div class="space-y-6" x-data="{ projectFilter: 'alle', searchQuery: '' }">
    {{-- ==================== FILAMENT PAGE HEADER (`fi-header`) ==================== --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="text-xs font-medium text-zinc-500">Overzicht &amp; Bedrijfsproces</div>
            <h1 class="text-2xl font-bold tracking-tight text-zinc-950 mt-0.5">Dashboard</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('ai.index') }}" class="fi-btn-secondary px-3.5 py-2 text-xs">
                <svg class="w-4 h-4 text-gcn-green-dark" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                </svg>
                <span>AI Aanvraag uitlezen</span>
            </a>
            <a href="{{ route('projects.index') }}" class="fi-btn-primary px-4 py-2 text-xs">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Nieuwe calculatie &amp; opname</span>
            </a>
        </div>
    </div>

    {{-- ==================== FILAMENT ACCOUNT + PROCES PIPELINE WIDGET ==================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        {{-- Filament Account Widget (`fi-wi-account`) --}}
        <div class="lg:col-span-4 fi-section p-5 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-11 h-11 rounded-full bg-zinc-900 text-white text-sm font-bold flex items-center justify-center shrink-0 ring-2 ring-gcn-green/40">
                    {{ $currentUser->avatar_initials ?: 'GN' }}
                </div>
                <div class="min-w-0">
                    <div class="text-sm font-bold text-zinc-950 truncate">Welkom, {{ $currentUser->name }}</div>
                    <div class="text-xs text-zinc-500 mt-0.5 flex items-center gap-1.5">
                        <span class="fi-badge fi-badge-success">{{ $currentUser->roleLabel() }}</span>
                        <span>• Glas Centrale Noord</span>
                    </div>
                </div>
            </div>
            <a href="{{ route('settings.index') }}" class="fi-btn-secondary px-2.5 py-1.5 text-xs shrink-0">
                Beheer
            </a>
        </div>

        {{-- Gewenst Bedrijfsproces (§2) als Filament Pipeline Widget --}}
        @php
            $steps = [
                ['step' => 1, 'label' => 'Calculatie & Offerte', 'count' => $pipelineCounts['aanvraag_calculatie'], 'href' => route('projects.index', ['status' => 'calculatie']), 'badge' => 'fi-badge-info'],
                ['step' => 2, 'label' => 'Werkvoorbereiding', 'count' => $pipelineCounts['werkvoorbereiding'], 'href' => route('orders.index'), 'badge' => 'fi-badge-warning'],
                ['step' => 3, 'label' => 'Bestellingen', 'count' => $pipelineCounts['besteld'], 'href' => route('orders.index'), 'badge' => 'fi-badge-gray'],
                ['step' => 4, 'label' => 'Planning & Uitvoering', 'count' => $pipelineCounts['planning_uitvoering'], 'href' => route('planning.index'), 'badge' => 'fi-badge-success'],
                ['step' => 5, 'label' => 'Nacalculatie & Gereed', 'count' => $pipelineCounts['gereed'], 'href' => route('projects.index', ['status' => 'gereed']), 'badge' => 'fi-badge-success'],
            ];
        @endphp
        <div class="lg:col-span-8 fi-section p-2 grid grid-cols-2 sm:grid-cols-5 divide-y sm:divide-y-0 sm:divide-x divide-zinc-200/80">
            @foreach($steps as $s)
                <a href="{{ $s['href'] }}" class="px-3.5 py-2.5 flex flex-col justify-between hover:bg-zinc-50 rounded-lg transition group">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-[11px] font-semibold text-zinc-400 group-hover:text-zinc-600">STAP {{ $s['step'] }}</span>
                        <span class="fi-badge {{ $s['badge'] }} tabular-nums">{{ $s['count'] }}</span>
                    </div>
                    <div class="text-xs font-semibold text-zinc-800 group-hover:text-gcn-green-darker mt-1.5 truncate">
                        {{ $s['label'] }}
                    </div>
                </a>
            @endforeach
        </div>
    </div>

    {{-- ==================== FILAMENT STATS OVERVIEW WIDGET (`fi-wi-stats-overview`) ==================== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Stat 1: Bestelmaten --}}
        <a href="{{ route('orders.index') }}" class="fi-section fi-section-interactive overflow-hidden flex flex-col justify-between">
            <div class="p-5 pb-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-zinc-500">Te bevestigen bestelmaten</span>
                    <span class="fi-badge {{ $openMeasurementsCount > 0 ? 'fi-badge-warning' : 'fi-badge-success' }}">§4 Controle</span>
                </div>
                <div class="mt-2 text-3xl font-bold tracking-tight text-zinc-950 tabular-nums">
                    {{ $openMeasurementsCount }}
                </div>
                <div class="mt-1.5 flex items-center gap-1.5 text-xs font-medium {{ $openMeasurementsCount > 0 ? 'text-amber-600' : 'text-gcn-green-darker' }}">
                    <span>{{ $openMeasurementsCount > 0 ? 'Geblokkeerd voor bestelling' : 'Alle maten gecontroleerd' }}</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                </div>
            </div>
            <svg class="w-full h-9 -mb-px" viewBox="0 0 200 36" preserveAspectRatio="none">
                <path d="M0,28 Q35,14 70,22 T140,12 T200,18 L200,36 L0,36 Z" fill="{{ $openMeasurementsCount > 0 ? 'rgba(245, 158, 11, 0.12)' : 'rgba(37, 142, 10, 0.12)' }}"/>
                <path d="M0,28 Q35,14 70,22 T140,12 T200,18" fill="none" stroke="{{ $openMeasurementsCount > 0 ? '#d97706' : '#258e0a' }}" stroke-width="1.75"/>
            </svg>
        </a>

        {{-- Stat 2: AI Voorstellen --}}
        <a href="{{ route('ai.index') }}" class="fi-section fi-section-interactive overflow-hidden flex flex-col justify-between">
            <div class="p-5 pb-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-zinc-500">AI-voorstellen ter controle</span>
                    <span class="fi-badge fi-badge-info">§6 AI</span>
                </div>
                <div class="mt-2 text-3xl font-bold tracking-tight text-zinc-950 tabular-nums">
                    {{ $pendingAiCount }}
                </div>
                <div class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-sky-700">
                    <span>Wacht op menselijke vrijgave</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <svg class="w-full h-9 -mb-px" viewBox="0 0 200 36" preserveAspectRatio="none">
                <path d="M0,26 Q40,24 80,15 T150,19 T200,10 L200,36 L0,36 Z" fill="rgba(14, 165, 233, 0.12)"/>
                <path d="M0,26 Q40,24 80,15 T150,19 T200,10" fill="none" stroke="#0284c7" stroke-width="1.75"/>
            </svg>
        </a>

        {{-- Stat 3: Robaws Koppeling --}}
        <a href="{{ route('robaws.index') }}" class="fi-section fi-section-interactive overflow-hidden flex flex-col justify-between">
            <div class="p-5 pb-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-zinc-500">Robaws API synchronisatie</span>
                    <span class="fi-badge {{ $failedSyncCount > 0 ? 'fi-badge-danger' : 'fi-badge-success' }}">§7 Sync</span>
                </div>
                <div class="mt-2 text-3xl font-bold tracking-tight {{ $failedSyncCount > 0 ? 'text-red-600' : 'text-zinc-950' }} tabular-nums">
                    {{ $failedSyncCount }}
                </div>
                <div class="mt-1.5 flex items-center gap-1.5 text-xs font-medium {{ $failedSyncCount > 0 ? 'text-red-600' : 'text-gcn-green-darker' }}">
                    <span>{{ $failedSyncCount > 0 ? 'Storing te herverwerken' : 'Alle dossiers synchroon' }}</span>
                </div>
            </div>
            <svg class="w-full h-9 -mb-px" viewBox="0 0 200 36" preserveAspectRatio="none">
                <path d="M0,22 Q50,20 95,22 T160,14 T200,12 L200,36 L0,36 Z" fill="{{ $failedSyncCount > 0 ? 'rgba(220, 38, 38, 0.12)' : 'rgba(37, 142, 10, 0.12)' }}"/>
                <path d="M0,22 Q50,20 95,22 T160,14 T200,12" fill="none" stroke="{{ $failedSyncCount > 0 ? '#dc2626' : '#258e0a' }}" stroke-width="1.75"/>
            </svg>
        </a>

        {{-- Stat 4: Nulmeting calculatietijd --}}
        <div class="fi-section overflow-hidden flex flex-col justify-between">
            <div class="p-5 pb-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-zinc-500">Nulmeting calculatietijd (§10)</span>
                    <span class="fi-badge fi-badge-success">-{{ $timeSavedPct }}%</span>
                </div>
                <div class="mt-2 text-3xl font-bold tracking-tight text-zinc-950 tabular-nums">
                    {{ $avgCalcMinutes }} min
                </div>
                <div class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-gcn-green-darker">
                    <span>T.o.v. Excel nulmeting ({{ $baselineMinutes }}m)</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"/></svg>
                </div>
            </div>
            <svg class="w-full h-9 -mb-px" viewBox="0 0 200 36" preserveAspectRatio="none">
                <path d="M0,8 Q45,12 90,18 T155,25 T200,28 L200,36 L0,36 Z" fill="rgba(37, 142, 10, 0.13)"/>
                <path d="M0,8 Q45,12 90,18 T155,25 T200,28" fill="none" stroke="#258e0a" stroke-width="1.75"/>
            </svg>
        </div>
    </div>

    {{-- ==================== FILAMENT TABLE WIDGET (`fi-ta-ctn`) ==================== --}}
    <div class="fi-section overflow-hidden">
        {{-- Filament Table Header + Filter Tabs + Search Toolbar --}}
        <div class="px-6 py-4 border-b border-zinc-200/80 flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <div>
                    <h2 class="text-base font-bold text-zinc-950">Projectdossiers &amp; Calculaties</h2>
                    <p class="text-xs text-zinc-500">Klik op een dossier om calculatie, werkpakket, bestellingen of Robaws-sync te beheren.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="fi-tabs">
                    <button type="button" @click="projectFilter = 'alle'" :class="projectFilter === 'alle' ? 'fi-tabs-item-active' : ''" class="fi-tabs-item">
                        <span>Alle</span>
                        <span class="fi-badge fi-badge-gray">{{ $projects->count() }}</span>
                    </button>
                    <button type="button" @click="projectFilter = 'calculatie'" :class="projectFilter === 'calculatie' ? 'fi-tabs-item-active' : ''" class="fi-tabs-item">
                        <span>Calculatie</span>
                    </button>
                    <button type="button" @click="projectFilter = 'uitvoering'" :class="projectFilter === 'uitvoering' ? 'fi-tabs-item-active' : ''" class="fi-tabs-item">
                        <span>Werkvoorb. &amp; Uitvoering</span>
                    </button>
                    <button type="button" @click="projectFilter = 'gereed'" :class="projectFilter === 'gereed' ? 'fi-tabs-item-active' : ''" class="fi-tabs-item">
                        <span>Gereed</span>
                    </button>
                </div>

                <div class="relative">
                    <svg class="w-4 h-4 text-zinc-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="search" x-model="searchQuery" placeholder="Zoek dossier, klant..."
                           class="text-xs pl-9 pr-3 py-1.5 w-48 sm:w-56">
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs font-semibold text-zinc-600 border-b border-zinc-200/90 bg-zinc-50/80">
                    <tr>
                        <th class="px-6 py-3">Calculatienr. &amp; Klant</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Bestelmaten (§4)</th>
                        <th class="px-4 py-3">Materiaalstatus</th>
                        <th class="px-4 py-3 text-right">Offerte incl. BTW</th>
                        <th class="px-6 py-3 text-right">Acties</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/70">
                    @foreach($projects as $project)
                        @php
                            $v = $project->versions->first();
                            $confirmedCount = $project->elements->where('measurement_status', 'bestelmaat_gecontroleerd')->count();
                            $totalEl = $project->elements->count();
                            $pctConfirmed = $totalEl > 0 ? round(($confirmedCount / $totalEl) * 100) : 0;
                            $mat = $project->materialStatusSummary();
                            $filterGroup = in_array($project->status, ['aanvraag', 'calculatie', 'offerte_verzonden'])
                                ? 'calculatie'
                                : ($project->status === 'gereed' ? 'gereed' : 'uitvoering');
                            $rowSearch = strtolower($project->calculation_number.' '.$project->title.' '.$project->customer->name.' '.$project->site_city);
                            $statusBadge = in_array($project->status, ['opdracht', 'in_uitvoering', 'gereed']) ? 'fi-badge-success' : 'fi-badge-info';
                        @endphp
                        <tr x-show="(projectFilter === 'alle' || projectFilter === '{{ $filterGroup }}') && (!searchQuery || '{{ addslashes($rowSearch) }}'.includes(searchQuery.toLowerCase()))"
                            class="hover:bg-zinc-50/80 transition">
                            <td class="px-6 py-3.5">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('projects.show', $project) }}" class="font-bold text-zinc-950 hover:text-gcn-green-darker">
                                        {{ $project->calculation_number }}
                                    </a>
                                    <span class="fi-badge fi-badge-gray">v{{ $project->active_version_number }}</span>
                                    <span class="text-xs font-semibold text-zinc-700">{{ $project->customer->name }}</span>
                                </div>
                                <div class="text-xs text-zinc-500 mt-0.5 truncate max-w-md">
                                    {{ $project->title }} • {{ $project->site_city }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="fi-badge {{ $statusBadge }}">
                                    <span class="w-1.5 h-1.5 rounded-full currentColor bg-current"></span>
                                    {{ $project->statusMeta()['label'] }}
                                </span>
                                @if($project->robaws_project_id)
                                    <div class="text-[11px] text-zinc-400 mt-1 font-mono">{{ $project->robaws_project_id }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="w-36 space-y-1">
                                    <div class="flex justify-between text-xs tabular-nums {{ $confirmedCount === $totalEl && $totalEl > 0 ? 'text-gcn-green-darker font-semibold' : 'text-amber-700 font-semibold' }}">
                                        <span>{{ $confirmedCount }} / {{ $totalEl }} gecontroleerd</span>
                                        <span>{{ $pctConfirmed }}%</span>
                                    </div>
                                    <div class="h-1.5 w-full rounded-full bg-zinc-100 overflow-hidden">
                                        <div class="h-full rounded-full {{ $confirmedCount === $totalEl && $totalEl > 0 ? 'bg-gcn-green-dark' : 'bg-amber-500' }}" style="width: {{ $pctConfirmed }}%"></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                <span class="fi-badge {{ $mat['ready'] ? 'fi-badge-success' : 'fi-badge-gray' }}">
                                    {{ $mat['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right font-bold tabular-nums text-zinc-950">
                                {{ $v ? '€ '.number_format((float) $v->total_incl_vat, 2, ',', '.') : '—' }}
                            </td>
                            <td class="px-6 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-3 text-xs font-semibold">
                                    <a href="{{ route('projects.show', $project) }}" class="text-gcn-green-darker hover:underline flex items-center gap-1">
                                        <span>Beheren</span>
                                    </a>
                                    <a href="{{ route('projects.show', ['project' => $project, 'tab' => 'werkvoorbereiding']) }}" class="text-zinc-500 hover:text-zinc-900">
                                        Werkpakket
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- ==================== ONDERSTE FILAMENT WIDGETS ==================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="fi-section overflow-hidden">
            <div class="px-6 py-4 border-b border-zinc-200/80 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-zinc-950 text-sm">Vandaag in uitvoering</h3>
                    <p class="text-xs text-zinc-500">Actieve ploegen en mobiele werkpakketten op locatie</p>
                </div>
                <a href="{{ route('execution.index') }}" class="fi-btn-secondary px-3 py-1.5 text-xs">Uitvoering &amp; Werkpakket →</a>
            </div>
            <div class="divide-y divide-zinc-200/70">
                @forelse($todaySchedules as $sched)
                    <div class="px-6 py-3.5 flex items-center justify-between gap-4 hover:bg-zinc-50/70 transition">
                        <div>
                            <div class="text-sm font-semibold text-zinc-900">{{ $sched->project->calculation_number }} — {{ $sched->project->title }}</div>
                            <div class="text-xs text-zinc-500 mt-0.5">{{ $sched->project->site_address }}, {{ $sched->project->site_city }} • {{ $sched->start_time }} – {{ $sched->end_time }}</div>
                        </div>
                        <a href="{{ route('execution.index', ['project_id' => $sched->project_id]) }}" class="fi-badge fi-badge-success hover:underline">
                            Werkpakket →
                        </a>
                    </div>
                @empty
                    <p class="px-6 py-8 text-xs text-zinc-500 text-center">Geen ploegen gepland voor vandaag.</p>
                @endforelse
            </div>
        </div>

        <div class="fi-section overflow-hidden">
            <div class="px-6 py-4 border-b border-zinc-200/80 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-zinc-950 text-sm">Wijzigingshistorie (§9)</h3>
                    <p class="text-xs text-zinc-500">Laatste mutaties in calculaties, prijzen en AI-controles</p>
                </div>
                <a href="{{ route('settings.index') }}" class="text-xs font-semibold text-zinc-500 hover:text-zinc-900">Volledig log →</a>
            </div>
            <div class="divide-y divide-zinc-200/70">
                @foreach($recentAudits->take(4) as $log)
                    <div class="px-6 py-3 text-xs flex items-start justify-between gap-4 hover:bg-zinc-50/70 transition">
                        <p class="text-zinc-600 leading-relaxed">
                            <strong class="text-zinc-950 font-semibold">{{ $log->user_name }}:</strong> {{ $log->summary }}
                        </p>
                        <span class="fi-badge fi-badge-gray tabular-nums shrink-0">{{ $log->created_at->diffForHumans(short: true) }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
