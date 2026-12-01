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
@endphp

<div class="space-y-6">
    {{-- Rustig Visueel Planbord (Voertuigen × Werkdagen) --}}
    <div class="fi-section overflow-hidden">
        <div class="px-6 py-4 border-b border-[#e3e6ea] flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display font-semibold text-base text-gcn-ink">Planbord</h2>
            <div class="flex items-center gap-4 text-xs text-gcn-muted">
                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#2b9610]"></span>Definitief</span>
                <span class="flex items-center gap-1.5"><span class="w-3.5 h-2.5 rounded plan-provisional inline-block"></span>Voorlopig</span>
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
                                        <a href="{{ route('projects.show', $cs->project) }}"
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

    {{-- Onderzijde: Lijst + Inplannen --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 fi-section overflow-hidden">
            <div class="px-6 py-4 border-b border-[#e3e6ea]">
                <h3 class="font-display font-semibold text-base text-gcn-ink">Geplande ritten</h3>
            </div>
            <div class="divide-y divide-[#eef0f3]">
                @foreach($schedules as $sched)
                    <div class="px-6 py-3.5 flex items-center justify-between gap-4 text-sm hover:bg-[#fafbfc] transition">
                        <div class="min-w-0">
                            <a href="{{ route('projects.show', $sched->project) }}" class="font-medium text-gcn-ink hover:text-[#2b9610] transition">{{ $sched->project->customer->name }}</a>
                            <div class="text-xs text-gcn-muted mt-0.5">
                                {{ $sched->planned_date->translatedFormat('D d-m') }} · {{ $sched->start_time }}–{{ $sched->end_time }} · {{ $sched->project->site_city }} · {{ collect($sched->crew_user_ids ?? [])->map(fn($id) => explode(' ', $usersMap[$id]->name ?? '')[0])->implode(' & ') }}
                            </div>
                        </div>
                        <div class="flex items-center gap-2.5 shrink-0">
                            <span class="fi-badge {{ in_array($sched->status, ['definitief', 'in_uitvoering', 'afgerond']) ? 'fi-badge-success' : 'fi-badge-warning' }}">
                                {{ $sched->statusMeta()['label'] }}
                            </span>
                            @if($sched->status === 'voorlopig')
                                <form action="{{ route('planning.promote', $sched) }}" method="POST">
                                    @csrf
                                    <button class="text-xs font-medium text-gcn-ink hover:underline cursor-pointer">Vrijgeven</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="fi-section p-6" x-data="plannerWidget('{{ route('planning.check') }}', '{{ csrf_token() }}')">
            <h3 class="font-display font-semibold text-base text-gcn-ink mb-4">Inplannen</h3>
            <form action="{{ route('planning.store') }}" method="POST" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-medium text-gcn-muted mb-1">Dossier</label>
                    <select name="project_id" x-model="projectId" @change="runCheck()" required class="w-full px-3 py-2">
                        @foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->customer->name }} ({{ $p->site_city }})</option>@endforeach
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
                <input type="hidden" name="start_time" value="07:30"><input type="hidden" name="end_time" value="16:00"><input type="hidden" name="estimated_hours" value="8">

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
                    <template x-if="checkResult && checkResult.alternatives.length > 0">
                        <div class="space-y-1">
                            <template x-for="alt in checkResult.alternatives" :key="alt.date">
                                <button type="button" @click="applyAlternative(alt)" class="w-full text-left px-3 py-2 rounded-xl bg-[#f1f5f8] text-gcn-ink font-medium hover:bg-[#e6eef4] cursor-pointer" x-text="'Voorstel: ' + alt.date_label + ' (' + alt.crew_names.join(' & ') + ')'"></button>
                            </template>
                        </div>
                    </template>
                    <template x-if="checkResult && checkResult.conflicts.length === 0">
                        <div class="px-3 py-2 rounded-xl bg-[#f1f8ef] text-[#236e0f] font-medium">Beschikbaar.</div>
                    </template>
                </div>

                <button type="submit" class="fi-btn-primary w-full text-xs">Inplannen</button>
            </form>
        </div>
    </div>
</div>

<script>
function plannerWidget(checkUrl, csrfToken) {
    return {
        projectId: '{{ $projects->first()?->id ?? '' }}',
        plannedDate: '{{ now()->toDateString() }}',
        status: 'definitief',
        crewIds: ['{{ $monteurs->first()?->id ?? '' }}'],
        resourceIds: ['{{ $resources->first()?->id ?? '' }}'],
        checkResult: null,
        async runCheck() {
            if (!this.projectId || this.crewIds.length === 0) return;
            try {
                const res = await fetch(checkUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                    body: JSON.stringify({ project_id: this.projectId, planned_date: this.plannedDate, crew_user_ids: this.crewIds, resource_ids: this.resourceIds, status: this.status })
                });
                if (res.ok) this.checkResult = await res.json();
            } catch (e) {}
        },
        applyAlternative(alt) {
            this.plannedDate = alt.date;
            this.crewIds = alt.crew_ids.map(String);
            this.resourceIds = [String(alt.vehicle_id)];
            this.runCheck();
        }
    };
}
</script>
@endsection
