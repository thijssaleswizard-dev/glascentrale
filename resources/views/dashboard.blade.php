@extends('layouts.app')

@section('title', 'Overzicht — Glas Centrale Noord')
@section('header', 'Overzicht Bedrijfsproces')

@section('content')
<div class="space-y-8" x-data="{ projectFilter: 'alle', searchQuery: '' }">
    {{-- Warme Hero Header met persoonlijke begroeting en snelle acties --}}
    <div class="apple-card p-6 lg:p-7 bg-gradient-to-br from-white via-white to-gcn-green-soft/45">
        <div class="flex flex-wrap items-center justify-between gap-5">
            <div class="space-y-1.5 max-w-2xl">
                @php $currentUser = $activeUser ?? \App\Support\RoleContext::currentUser(); @endphp
                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-gcn-green-soft border border-gcn-green-border text-[11px] font-semibold text-gcn-green-darker">
                    <span class="w-1.5 h-1.5 rounded-full bg-gcn-green"></span>
                    <span>Actieve werkruimte • {{ $currentUser->name }} ({{ $currentUser->roleLabel() }})</span>
                </div>
                <h2 class="text-2xl font-bold text-gcn-slate">Glas Centrale Noord — Projectoverzicht</h2>
                <p class="text-sm text-gcn-muted leading-relaxed">
                    Gegevens één keer vastleggen: van aanvraag en calculatie naar werkvoorbereiding, leveranciersbestellingen, personeelsplanning en nacalculatie.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('ai.index') }}" class="btn-apple-secondary px-4 py-2.5 text-xs">
                    <svg class="w-4 h-4 text-gcn-green-dark" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                    </svg>
                    <span>AI Aanvraag uitlezen</span>
                </a>
                <a href="{{ route('projects.index') }}" class="btn-apple-primary px-4 py-2.5 text-xs">
                    <span>+ Nieuwe calculatie & opname</span>
                </a>
            </div>
        </div>

        {{-- Interactieve 5-staps Bedrijfsproces Pipeline (§2) --}}
        @php
            $steps = [
                ['step' => 1, 'label' => 'Calculatie & Offerte', 'sub' => 'Opname & prijslijst', 'count' => $pipelineCounts['aanvraag_calculatie'], 'href' => route('projects.index', ['status' => 'calculatie'])],
                ['step' => 2, 'label' => 'Werkvoorbereiding', 'sub' => 'Werkpakket & maten', 'count' => $pipelineCounts['werkvoorbereiding'], 'href' => route('orders.index')],
                ['step' => 3, 'label' => 'Bestellingen', 'sub' => 'Glas, latten & rooster', 'count' => $pipelineCounts['besteld'], 'href' => route('orders.index')],
                ['step' => 4, 'label' => 'Planning & Uitvoering', 'sub' => 'Ploeg, bus & mobiel', 'count' => $pipelineCounts['planning_uitvoering'], 'href' => route('planning.index')],
                ['step' => 5, 'label' => 'Nacalculatie & Gereed', 'sub' => 'Uren, marge & Robaws', 'count' => $pipelineCounts['gereed'], 'href' => route('projects.index', ['status' => 'gereed'])],
            ];
        @endphp
        <div class="mt-6 pt-5 border-t border-gcn-border/80 grid grid-cols-1 sm:grid-cols-5 gap-2.5">
            @foreach($steps as $s)
                <a href="{{ $s['href'] }}"
                   class="group relative flex items-center justify-between gap-3 px-4 py-3 rounded-xl bg-gcn-surface/90 border border-gcn-border/80 hover:bg-white hover:border-gcn-green-border hover:shadow-[0_4px_12px_rgba(28,25,23,0.05)] transition">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-gcn-canvas group-hover:bg-gcn-green-soft text-[11px] font-bold text-gcn-slate group-hover:text-gcn-green-darker flex items-center justify-center transition">
                                {{ $s['step'] }}
                            </span>
                            <span class="text-xs font-semibold text-gcn-slate truncate">{{ $s['label'] }}</span>
                        </div>
                        <div class="text-[11px] text-gcn-muted mt-0.5 pl-6.5 truncate">{{ $s['sub'] }}</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-white border border-gcn-border/80 text-sm font-bold text-gcn-slate tabular-nums group-hover:border-gcn-green-border group-hover:text-gcn-green-darker transition">
                        {{ $s['count'] }}
                    </span>
                </a>
            @endforeach
        </div>
    </div>

    {{-- 4 Rijkere Kern-indicatoren met visuele voortgangsbalken --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('orders.index') }}" class="apple-card apple-card-interactive p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-gcn-muted">Te bevestigen bestelmaten</span>
                <span class="w-7 h-7 rounded-lg {{ $openMeasurementsCount > 0 ? 'bg-amber-50 text-amber-700 border border-amber-200/70' : 'bg-gcn-green-soft text-gcn-green-darker' }} flex items-center justify-center text-xs font-bold">
                    {{ $openMeasurementsCount > 0 ? '!' : '✓' }}
                </span>
            </div>
            <div class="mt-3">
                <div class="flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-gcn-slate tabular-nums">{{ $openMeasurementsCount }}</span>
                    <span class="text-xs {{ $openMeasurementsCount > 0 ? 'text-amber-700 font-medium' : 'text-gcn-green-darker font-medium' }}">
                        {{ $openMeasurementsCount > 0 ? 'wacht op maatcontrole' : 'alles gecontroleerd' }}
                    </span>
                </div>
                <p class="text-[11px] text-gcn-muted mt-1.5">Blokkeert vrijgave van bestelling bij fotomaat (§4)</p>
            </div>
        </a>

        <a href="{{ route('ai.index') }}" class="apple-card apple-card-interactive p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-gcn-muted">AI-voorstellen ter controle</span>
                <span class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-gcn-canvas border border-gcn-border text-gcn-slate-light">§6 Controle</span>
            </div>
            <div class="mt-3">
                <div class="flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-gcn-slate tabular-nums">{{ $pendingAiCount }}</span>
                    <span class="text-xs text-gcn-muted">wacht op medewerker</span>
                </div>
                <p class="text-[11px] text-gcn-muted mt-1.5">Aanvragen, bevestigingen & fotomaten</p>
            </div>
        </a>

        <a href="{{ route('robaws.index') }}" class="apple-card apple-card-interactive p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-gcn-muted">Robaws koppeling</span>
                <span class="w-2.5 h-2.5 rounded-full {{ $failedSyncCount > 0 ? 'bg-red-500' : 'bg-gcn-green' }}"></span>
            </div>
            <div class="mt-3">
                <div class="flex items-baseline gap-2">
                    <span class="text-2xl font-bold {{ $failedSyncCount > 0 ? 'text-red-600' : 'text-gcn-slate' }} tabular-nums">{{ $failedSyncCount }}</span>
                    <span class="text-xs {{ $failedSyncCount > 0 ? 'text-red-700 font-medium' : 'text-gcn-green-darker font-medium' }}">
                        {{ $failedSyncCount > 0 ? 'storing te herverwerken' : '1-op-1 synchroon' }}
                    </span>
                </div>
                <p class="text-[11px] text-gcn-muted mt-1.5">Beveiligd tegen dubbele records (§7)</p>
            </div>
        </a>

        <div class="apple-card p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium text-gcn-muted">Nulmeting calculatietijd (§10)</span>
                <span class="px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-gcn-green-soft text-gcn-green-darker border border-gcn-green-border">-{{ $timeSavedPct }}%</span>
            </div>
            <div class="mt-3">
                <div class="flex items-baseline justify-between">
                    <span class="text-2xl font-bold text-gcn-slate tabular-nums">{{ $avgCalcMinutes }} min</span>
                    <span class="text-[11px] text-gcn-muted">Excel: {{ $baselineMinutes }} min</span>
                </div>
                <div class="mt-2 h-1.5 w-full rounded-full bg-gcn-canvas overflow-hidden">
                    <div class="h-full rounded-full bg-gcn-green-dark" style="width: {{ max(15, 100 - $timeSavedPct) }}%"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Lopende Projecten met directe filtertabs & zoekveld (zonder pagina-herlaad!) --}}
    <div class="apple-card overflow-hidden">
        <div class="px-6 py-4 border-b border-gcn-border/80 flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <h3 class="font-semibold text-gcn-slate text-base">Lopende Projectdossiers</h3>
                <div class="apple-segment">
                    <button type="button" @click="projectFilter = 'alle'" :class="projectFilter === 'alle' ? 'apple-segment-item-active' : ''" class="apple-segment-item">Alle ({{ $projects->count() }})</button>
                    <button type="button" @click="projectFilter = 'calculatie'" :class="projectFilter === 'calculatie' ? 'apple-segment-item-active' : ''" class="apple-segment-item">Calculatie</button>
                    <button type="button" @click="projectFilter = 'uitvoering'" :class="projectFilter === 'uitvoering' ? 'apple-segment-item-active' : ''" class="apple-segment-item">Werkvoorb. & Uitvoering</button>
                    <button type="button" @click="projectFilter = 'gereed'" :class="projectFilter === 'gereed' ? 'apple-segment-item-active' : ''" class="apple-segment-item">Gereed</button>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <input type="search" x-model="searchQuery" placeholder="Filter op klant, nr. of plaats..."
                       class="text-xs px-3 py-1.5 w-48 sm:w-56 border border-gcn-border">
                <a href="{{ route('projects.index') }}" class="text-xs font-semibold text-gcn-green-darker hover:underline shrink-0">Volledig overzicht →</a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-gcn-muted border-b border-gcn-border/80 bg-gcn-surface">
                    <tr>
                        <th class="px-6 py-3.5 font-medium">Project, Klant & Locatie</th>
                        <th class="px-4 py-3.5 font-medium">Status & Robaws</th>
                        <th class="px-4 py-3.5 font-medium">Voortgang Bestelmaten</th>
                        <th class="px-4 py-3.5 font-medium">Materiaalstatus</th>
                        <th class="px-6 py-3.5 font-medium text-right">Offerte & Snelle Actie</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gcn-border/65">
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
                        @endphp
                        <tr x-show="(projectFilter === 'alle' || projectFilter === '{{ $filterGroup }}') && (!searchQuery || '{{ addslashes($rowSearch) }}'.includes(searchQuery.toLowerCase()))"
                            class="group hover:bg-gcn-surface/90 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('projects.show', $project) }}" class="font-bold text-gcn-slate group-hover:text-gcn-green-darker transition">
                                        {{ $project->calculation_number }}
                                    </a>
                                    <span class="px-2 py-0.5 rounded-md bg-gcn-canvas text-[11px] font-medium text-gcn-slate-light">v{{ $project->active_version_number }}</span>
                                    <span class="text-xs font-medium text-gcn-slate">{{ $project->customer->name }}</span>
                                </div>
                                <div class="text-xs text-gcn-muted mt-0.5 truncate max-w-md">
                                    {{ $project->title }} • {{ $project->site_city }}
                                </div>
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
                            <td class="px-4 py-4">
                                <div class="w-36 space-y-1">
                                    <div class="flex justify-between text-xs tabular-nums {{ $confirmedCount === $totalEl && $totalEl > 0 ? 'text-gcn-green-darker font-semibold' : 'text-amber-700 font-medium' }}">
                                        <span>{{ $confirmedCount }} / {{ $totalEl }} ruitgroepen</span>
                                        <span>{{ $pctConfirmed }}%</span>
                                    </div>
                                    <div class="h-1.5 w-full rounded-full bg-gcn-canvas overflow-hidden">
                                        <div class="h-full rounded-full {{ $confirmedCount === $totalEl && $totalEl > 0 ? 'bg-gcn-green-dark' : 'bg-amber-500' }}" style="width: {{ $pctConfirmed }}%"></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-xs">
                                <span class="{{ $mat['ready'] ? 'text-gcn-green-darker font-semibold' : 'text-gcn-slate-light' }}">
                                    {{ $mat['label'] }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="font-bold tabular-nums text-gcn-slate">
                                    {{ $v ? '€ '.number_format((float) $v->total_incl_vat, 2, ',', '.') : '—' }}
                                </div>
                                <div class="mt-1 flex items-center justify-end gap-2 text-xs">
                                    <a href="{{ route('projects.show', ['project' => $project, 'tab' => 'calculatie']) }}" class="text-gcn-muted hover:text-gcn-slate">Calculatie</a>
                                    <span class="text-gcn-border">•</span>
                                    <a href="{{ route('projects.show', ['project' => $project, 'tab' => 'werkvoorbereiding']) }}" class="font-semibold text-gcn-green-darker hover:underline">Werkpakket →</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Onderste rij: Vandaag in uitvoering + Recente wijzigingshistorie --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="apple-card p-6 space-y-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-gcn-green"></span>
                    <h3 class="font-semibold text-gcn-slate text-sm">Vandaag in uitvoering</h3>
                </div>
                <a href="{{ route('execution.index') }}" class="text-xs font-semibold text-gcn-green-darker hover:underline">Open mobiel werkpakket →</a>
            </div>
            <div class="space-y-3">
                @forelse($todaySchedules as $sched)
                    <div class="p-3.5 rounded-xl bg-gcn-surface border border-gcn-border/80 flex items-center justify-between gap-4">
                        <div>
                            <div class="text-sm font-semibold text-gcn-slate">{{ $sched->project->calculation_number }} — {{ $sched->project->title }}</div>
                            <div class="text-xs text-gcn-muted mt-0.5">{{ $sched->project->site_address }}, {{ $sched->project->site_city }} • {{ $sched->start_time }} – {{ $sched->end_time }}</div>
                        </div>
                        <a href="{{ route('execution.index', ['project_id' => $sched->project_id]) }}" class="btn-apple-secondary px-3 py-1.5 text-xs shrink-0">
                            Werkpakket →
                        </a>
                    </div>
                @empty
                    <p class="text-xs text-gcn-muted py-4 text-center">Geen ploegen gepland voor vandaag.</p>
                @endforelse
            </div>
        </div>

        <div class="apple-card p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-gcn-slate text-sm">Recente wijzigingshistorie (§9)</h3>
                <a href="{{ route('settings.index') }}" class="text-xs font-medium text-gcn-muted hover:text-gcn-slate">Volledig auditlog →</a>
            </div>
            <div class="space-y-2.5">
                @foreach($recentAudits->take(4) as $log)
                    <div class="p-3 rounded-xl bg-gcn-surface/80 border border-gcn-border/60 text-xs flex items-start justify-between gap-4">
                        <p class="text-gcn-slate-light leading-relaxed">
                            <strong class="text-gcn-slate font-semibold">{{ $log->user_name }}:</strong> {{ $log->summary }}
                        </p>
                        <span class="text-[11px] text-gcn-muted shrink-0 tabular-nums">{{ $log->created_at->diffForHumans(short: true) }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
