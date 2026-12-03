@extends('layouts.app')

@section('title', 'Planning')
@section('header', 'Planning')

@section('content')
@php
    $vehicles = $resources->where('type', 'voertuig')->values();
    $boardDays = collect();
    $cursor = now()->startOfDay();
    while ($boardDays->count() < 5) {
        if (! $cursor->isWeekend()) {
            $boardDays->push($cursor->copy());
        }
        $cursor->addDay();
    }
    foreach ($schedules as $s) {
        if ($s->planned_date->gte(now()->startOfDay()) && ! $boardDays->contains(fn($d) => $d->isSameDay($s->planned_date))) {
            $boardDays->push($s->planned_date->copy()->startOfDay());
        }
    }
    $boardDays = $boardDays->sortBy(fn($d) => $d->timestamp)->take(6)->values();

    $initialPid = $selectedProjectId ?: ($projects->first()?->id ?? '');
    $initialProject = $projects->firstWhere('id', (int) $initialPid) ?? $projects->first();
    $initialStatus = ($initialProject && $initialProject->materialStatusSummary()['ready']) ? 'definitief' : 'voorlopig';
    $projectHoursMap = $projects->mapWithKeys(fn($p) => [(string) $p->id => max(1.0, round((float) ($p->versions->first()?->total_hours ?? 6.0), 1))])->all();
    $unscheduledReady = $projects->filter(fn($p) => $p->schedules->isEmpty() && $p->materialStatusSummary()['ready']);
@endphp

<div class="space-y-6">
    @if($unscheduledReady->isNotEmpty())
        <div class="fi-section px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-xs bg-[#f8fbf8] border-[#cfe5cc]">
            <span class="text-[#236e0f]">
                <strong>Klaar voor definitieve inplanning (materiaal compleet):</strong>
                {{ $unscheduledReady->map(fn($p) => $p->customer->name.' ('.$p->site_city.')')->implode(' · ') }}
            </span>
            <a href="{{ route('planning.index', ['project_id' => $unscheduledReady->first()->id]) }}" class="fi-btn-primary text-xs !min-h-[32px] !py-1 !px-3">
                Selecteer dossier →
            </a>
        </div>
    @endif

    {{-- Rustig Visueel Planbord (Voertuigen × Werkdagen) --}}
    <div class="fi-section overflow-hidden">
        <div class="px-6 py-4 border-b border-[#e3e6ea] flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display font-semibold text-base text-gcn-ink">Planbord</h2>
            <div class="flex items-center gap-4 text-xs text-gcn-muted">
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#2b9610]"></span>Definitief (materiaal compleet)</span>
                <span class="flex items-center gap-1.5"><span class="w-3.5 h-2.5 rounded plan-provisional inline-block"></span>Voorlopig (wacht op levering)</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <div class="min-w-[760px]">
                <div class="grid border-b border-[#e3e6ea] bg-[#fafbfc] text-xs font-medium text-gcn-muted"
                     style="grid-template-columns: 185px repeat({{ $boardDays->count() }}, minmax(115px, 1fr));">
                    <div class="px-4 py-3">Bus / Ploeg</div>
                    @foreach($boardDays as $day)
                        @php $isToday = $day->isToday(); @endphp
                        <div class="px-3 py-2.5 border-l border-[#eef0f3] {{ $isToday ? 'bg-[#f1f5f8]' : '' }}">
                            <div class="uppercase text-[10px] tracking-wider">{{ $day->translatedFormat('D') }}</div>
                            <div class="font-display font-semibold text-sm text-gcn-ink">{{ $day->format('d-m') }}</div>
                        </div>
                    @endforeach
                </div>

                <div class="divide-y divide-[#eef0f3]">
                    @foreach($vehicles as $veh)
                        <div class="grid items-stretch"
                             style="grid-template-columns: 185px repeat({{ $boardDays->count() }}, minmax(115px, 1fr));">
                            <div class="px-4 py-4 bg-white flex flex-col justify-center">
                                <span class="font-display font-semibold text-xs text-gcn-ink">{{ $veh->code }}</span>
                                <span class="text-[11px] text-gcn-muted truncate mt-0.5">{{ str_replace(['Servicebus 1 — ', 'Servicebus 2 — '], '', $veh->name) }}</span>
                            </div>

                            @foreach($boardDays as $day)
                                @php
                                    $cellSchedules = $schedules->filter(fn($s) => $s->planned_date->isSameDay($day) && in_array($veh->id, $s->resource_ids ?? [], false));
                                @endphp
                                <div class="p-2 border-l border-[#eef0f3] min-h-[80px] {{ $day->isToday() ? 'bg-[#f8fafb]' : '' }} space-y-1.5">
                                    @foreach($cellSchedules as $cs)
                                        @php
                                            $isProvisional = $cs->status === 'voorlopig';
                                            $crewShort = collect($cs->crew_user_ids ?? [])->map(fn($id) => explode(' ', $usersMap[$id]->name ?? '')[0])->implode(' & ');
                                        @endphp
                                        <a href="{{ route('projects.show', ['project' => $cs->project, 'tab' => 'planning']) }}"
                                           class="block p-2.5 rounded-xl text-xs transition {{ $isProvisional ? 'plan-provisional' : 'bg-[#f1f5f8] hover:bg-[#e6eef4] border border-[#d0dde6] text-gcn-ink' }}">
                                            <div class="flex items-center justify-between gap-1 font-display font-semibold text-[11px]">
                                                <span class="flex items-center gap-1.5 truncate">
                                                    @if(! $isProvisional)<span class="w-1.5 h-1.5 rounded-full bg-[#2b9610] shrink-0"></span>@endif
                                                    <span class="truncate">{{ $cs->project->site_city }}</span>
                                                </span>
                                                <span class="text-gcn-muted tabular-nums">{{ $cs->start_time }}</span>
                                            </div>
                                            <div class="truncate font-medium mt-0.5">{{ $cs->project->customer->name }}</div>
                                            <div class="text-[10.5px] text-gcn-muted truncate mt-0.5">{{ $crewShort }}</div>
                                        </a>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Onderzijde: Filament Tabel Geplande ritten + Synchroon Inplannen --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 fi-ta" x-data="{ pq: '' }">
            <div class="fi-ta-header">
                <div class="flex items-center gap-2.5">
                    <h3 class="font-display font-semibold text-base text-gcn-ink">Geplande ritten</h3>
                    <span class="fi-badge fi-badge-gray tabular-nums">{{ $schedules->count() }}</span>
                </div>
                <div class="fi-ta-search-wrap">
                    <svg class="fi-ta-search-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="search" x-model="pq" placeholder="Filter op klant of plaats..." class="fi-ta-search-input w-48 sm:w-56">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="fi-ta-table">
                    <thead class="fi-ta-thead">
                        <tr>
                            <th class="fi-ta-th">Datum</th>
                            <th class="fi-ta-th">Dossier</th>
                            <th class="fi-ta-th">Klant &amp; Plaats</th>
                            <th class="fi-ta-th">Ploeg</th>
                            <th class="fi-ta-th">Status</th>
                            <th class="fi-ta-th text-right">Actie</th>
                        </tr>
                    </thead>
                    <tbody class="fi-ta-tbody">
                        @foreach($schedules as $sched)
                            @php
                                $crewNames = collect($sched->crew_user_ids ?? [])->map(fn($id) => explode(' ', $usersMap[$id]->name ?? '')[0])->implode(' & ');
                                $pSearch = strtolower($sched->project->calculation_number.' '.$sched->project->customer->name.' '.$sched->project->site_city.' '.$crewNames);
                            @endphp
                            <tr x-show="!pq || '{{ addslashes($pSearch) }}'.includes(pq.toLowerCase())" class="fi-ta-tr">
                                <td class="fi-ta-td text-xs whitespace-nowrap">
                                    <div class="font-display font-semibold text-gcn-ink">{{ $sched->planned_date->translatedFormat('D d-m') }}</div>
                                    <div class="text-gcn-muted tabular-nums">{{ $sched->start_time }}–{{ $sched->end_time }}</div>
                                </td>
                                <td class="fi-ta-td whitespace-nowrap">
                                    <a href="{{ route('projects.show', ['project' => $sched->project, 'tab' => 'planning']) }}" class="fi-ta-code hover:border-[#89a8ba]">
                                        {{ $sched->project->calculation_number }}
                                    </a>
                                </td>
                                <td class="fi-ta-td">
                                    <a href="{{ route('projects.show', ['project' => $sched->project, 'tab' => 'planning']) }}" class="font-medium text-gcn-ink hover:text-[#2b9610] transition">
                                        {{ $sched->project->customer->name }}
                                    </a>
                                    <div class="text-xs text-gcn-muted">{{ $sched->project->site_city }}</div>
                                </td>
                                <td class="fi-ta-td text-xs whitespace-nowrap">{{ $crewNames }}</td>
                                <td class="fi-ta-td whitespace-nowrap">
                                    <span class="fi-badge {{ in_array($sched->status, ['definitief', 'in_uitvoering', 'afgerond']) ? 'fi-badge-success' : 'fi-badge-warning' }}">
                                        {{ $sched->statusMeta()['label'] }}
                                    </span>
                                </td>
                                <td class="fi-ta-td text-right whitespace-nowrap">
                                    @if($sched->status === 'voorlopig')
                                        <form action="{{ route('planning.promote', $sched) }}" method="POST" data-sync class="inline">
                                            @csrf
                                            <button class="fi-ta-action">Vrijgeven →</button>
                                        </form>
                                    @else
                                        <a href="{{ route('execution.index', ['project_id' => $sched->project_id]) }}" class="fi-ta-action-muted">Werkpakket →</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="fi-ta-footer">
                <span>Toont {{ $schedules->count() }} ingeplande ritten</span>
                <span>Totaal ingepland: <strong class="text-gcn-ink tabular-nums">{{ number_format((float) $schedules->sum('estimated_hours'), 1, ',', '.') }} uur</strong></span>
            </div>
        </div>

        <div class="fi-section p-6"
             x-data="plannerWidget(
                 '{{ route('planning.check') }}',
                 '{{ csrf_token() }}',
                 '{{ $initialPid }}',
                 @js($monteurs->take(1)->pluck('id')->values()),
                 @js($vehicles->take(1)->pluck('id')->values()),
                 '{{ $initialStatus }}',
                 @js($projectHoursMap)
             )">
            <h3 class="font-display font-semibold text-base text-gcn-ink mb-4">Inplannen</h3>
            <form action="{{ route('planning.store') }}" method="POST" data-sync class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-medium text-gcn-muted mb-1">Dossier</label>
                    <select name="project_id" x-model="projectId" @change="onProjectChange()" required class="w-full px-3 py-2">
                        @foreach($projects as $p)
                            <option value="{{ $p->id }}">
                                {{ $p->customer->name }} ({{ $p->site_city }}) · {{ $p->materialStatusSummary()['ready'] ? '✓ Compleet' : '⏳ Bestelling' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-medium text-gcn-muted mb-1">Datum</label>
                        <input type="date" name="planned_date" x-model="plannedDate" @change="runCheck()" required class="w-full px-2.5 py-2">
                    </div>
                    <div>
                        <label class="block font-medium text-gcn-muted mb-1">Type</label>
                        <select name="status" x-model="status" @change="runCheck()" class="w-full px-2.5 py-2">
                            <option value="definitief">Definitief</option>
                            <option value="voorlopig">Voorlopig</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-medium text-gcn-muted mb-1">Begrote uren</label>
                    <input type="number" step="0.5" name="estimated_hours" x-model="estimatedHours" required class="w-full px-2.5 py-1.5 font-display font-semibold">
                </div>

                <input type="hidden" name="start_time" value="07:30">
                <input type="hidden" name="end_time" value="16:00">

                <div>
                    <label class="block font-medium text-gcn-muted mb-1.5">Ploeg</label>
                    <div class="grid grid-cols-2 gap-1.5 p-2.5 rounded-xl bg-[#f6f7f9] border border-[#e3e6ea]">
                        @foreach($monteurs as $m)
                            <label class="flex items-center gap-2 cursor-pointer text-gcn-ink">
                                <input type="checkbox" name="crew_user_ids[]" value="{{ $m->id }}" x-model="crewIds" @change="runCheck()">
                                <span class="truncate">{{ explode(' ', $m->name)[0] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block font-medium text-gcn-muted mb-1.5">Bus &amp; materieel</label>
                    <div class="space-y-1 p-2.5 rounded-xl bg-[#f6f7f9] border border-[#e3e6ea] max-h-32 overflow-y-auto">
                        @foreach($resources as $res)
                            <label class="flex items-center gap-2 cursor-pointer text-gcn-muted">
                                <input type="checkbox" name="resource_ids[]" value="{{ $res->id }}" x-model="resourceIds" @change="runCheck()">
                                <span class="truncate"><strong class="font-medium text-gcn-ink">{{ $res->code }}</strong> · {{ $res->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div x-show="checkResult" x-cloak class="space-y-2">
                    <template x-if="checkResult && checkResult.conflicts.length > 0">
                        <div class="p-3 rounded-xl bg-[#fbecec] text-[#b8322f] space-y-1">
                            <template x-for="c in checkResult.conflicts" :key="c.message"><div x-text="c.message"></div></template>
                        </div>
                    </template>
                    <template x-if="checkResult && checkResult.warnings && checkResult.warnings.length > 0">
                        <div class="p-2.5 rounded-xl bg-[#fcf4e3] text-[#7c4d12] space-y-1">
                            <template x-for="w in checkResult.warnings" :key="w"><div x-text="w"></div></template>
                        </div>
                    </template>
                    <template x-if="checkResult && checkResult.alternatives.length > 0">
                        <div class="space-y-1">
                            <template x-for="alt in checkResult.alternatives" :key="alt.date">
                                <button type="button" @click="applyAlternative(alt)" class="w-full text-left px-3 py-2 rounded-xl bg-[#f1f5f8] text-gcn-ink font-medium hover:bg-[#e6eef4] cursor-pointer" x-text="'Voorstel: ' + alt.date_label + ' (' + alt.crew_names.join(' & ') + ')'"></button>
                            </template>
                        </div>
                    </template>
                    <template x-if="checkResult && checkResult.conflicts.length === 0">
                        <div class="px-3 py-2 rounded-xl bg-[#f1f8ef] text-[#236e0f] font-medium">Beschikbaar — direct inplanbaar.</div>
                    </template>
                </div>

                <button type="submit" class="fi-btn-primary w-full text-xs">Inplannen</button>
            </form>
        </div>
    </div>
</div>
@endsection
