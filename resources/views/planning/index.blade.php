@extends('layouts.app')

@section('title', 'Personeelsplanning')
@section('header', 'Personeelsplanning & Materieel')

@section('content')
<div class="space-y-6" x-data="{ showLeaveForm: false }">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="text-xs font-medium text-zinc-500">Personeelsplanning › Planbord</div>
            <h1 class="text-2xl font-bold tracking-tight text-zinc-950 mt-0.5">Personeelsplanning &amp; Materieel</h1>
        </div>
        <button type="button" @click="showLeaveForm = !showLeaveForm" class="fi-btn-secondary px-3.5 py-2 text-xs">
            <span x-text="showLeaveForm ? 'Sluiten' : '+ Verlof / afwezigheid registreren'"></span>
        </button>
    </div>
    @if(session('planning_alternatives') && count(session('planning_alternatives')) > 0)
        <div class="bg-gcn-ice-soft border border-gcn-ice rounded-2xl p-5 space-y-3 text-xs shadow-xs">
            <div class="font-semibold text-gcn-slate text-sm">Passende alternatieven (planner houdt controle §5)</div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @foreach(session('planning_alternatives') as $alt)
                    <div class="p-3.5 rounded-xl bg-white border border-gcn-border space-y-1">
                        <div class="font-semibold text-gcn-green-darker">{{ $alt['date_label'] }}</div>
                        <div>Ploeg: {{ implode(' & ', $alt['crew_names']) }}</div>
                        <div class="text-gcn-muted">{{ $alt['vehicle_name'] }} • {{ $alt['note'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        {{-- Inplannen formulier op basis van alle factoren uit §5 --}}
        <div class="apple-card p-6 space-y-4"
             x-data="plannerWidget('{{ route('planning.check') }}', '{{ csrf_token() }}')">
            <div>
                <h2 class="font-semibold text-gcn-slate text-sm">Project inplannen (§5)</h2>
                <p class="text-xs text-gcn-muted mt-0.5">
                    Toetst op werkduur, benodigde ploeg, vaardigheden, verlof, reistijd, voertuigen, hulpmiddelen, materiaalbeschikbaarheid en afgesproken uitvoeringsdatum.
                </p>
            </div>

            <form action="{{ route('planning.store') }}" method="POST" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="text-gcn-muted block mb-1">Project & materiaalvoorwaarde</label>
                    <select name="project_id" x-model="projectId" @change="runCheck()" required class="w-full border border-gcn-border px-2.5 py-2">
                        @foreach($projects as $p)
                            @php $mat = $p->materialStatusSummary(); @endphp
                            <option value="{{ $p->id }}">
                                {{ $p->calculation_number }} — {{ $p->site_city }} ({{ $mat['ready'] ? '✓ Materiaal gereed' : $mat['label'] }}{{ $p->agreed_execution_date ? ' • Afspraak: '.$p->agreed_execution_date->format('d-m') : '' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="text-gcn-muted block mb-1">Uitvoeringsdatum</label>
                        <input type="date" name="planned_date" x-model="plannedDate" @change="runCheck()" required class="w-full border border-gcn-border px-2.5 py-2">
                    </div>
                    <div>
                        <label class="text-gcn-muted block mb-1">Status</label>
                        <select name="status" x-model="status" @change="runCheck()" class="w-full border border-gcn-border px-2.5 py-2">
                            <option value="definitief">Definitief (vereist materiaal gereed)</option>
                            <option value="voorlopig">Voorlopig (reservering)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div><label class="text-gcn-muted block mb-1">Start</label><input type="text" name="start_time" value="07:30" class="w-full border border-gcn-border px-2 py-1.5"></div>
                    <div><label class="text-gcn-muted block mb-1">Einde</label><input type="text" name="end_time" value="16:00" class="w-full border border-gcn-border px-2 py-1.5"></div>
                    <div><label class="text-gcn-muted block mb-1">Werkduur (u)</label><input type="number" step="0.5" name="estimated_hours" value="8" class="w-full border border-gcn-border px-2 py-1.5"></div>
                </div>

                <div>
                    <label class="text-gcn-muted block mb-1">Benodigde ploeg & vaardigheden</label>
                    <div class="space-y-1.5 max-h-40 overflow-y-auto p-3 rounded-xl bg-gcn-surface border border-gcn-border">
                        @foreach($monteurs as $m)
                            <label class="flex items-start gap-2.5 cursor-pointer py-0.5">
                                <input type="checkbox" name="crew_user_ids[]" value="{{ $m->id }}" x-model="crewIds" @change="runCheck()" class="mt-0.5 rounded text-gcn-green-dark">
                                <span><strong class="font-medium text-gcn-slate">{{ $m->name }}</strong> <span class="text-gcn-muted block text-[11px]">{{ implode(', ', $m->skills ?? []) }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="text-gcn-muted block mb-1">Beschikbare voertuigen & hulpmiddelen</label>
                    <div class="space-y-1.5 max-h-36 overflow-y-auto p-3 rounded-xl bg-gcn-surface border border-gcn-border">
                        @foreach($resources as $res)
                            <label class="flex items-center gap-2.5 cursor-pointer py-0.5">
                                <input type="checkbox" name="resource_ids[]" value="{{ $res->id }}" x-model="resourceIds" @change="runCheck()" class="rounded text-gcn-green-dark">
                                <span class="text-gcn-slate"><strong class="font-medium">{{ $res->code }}</strong> — {{ $res->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <input type="text" name="notes" placeholder="Opmerking voor uitvoering (optioneel)" class="w-full border border-gcn-border px-2.5 py-2">

                <div x-show="checkResult" x-cloak class="space-y-2">
                    <template x-if="checkResult && checkResult.conflicts.length > 0">
                        <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 space-y-1">
                            <template x-for="c in checkResult.conflicts" :key="c.message"><div x-text="'• ' + c.message"></div></template>
                        </div>
                    </template>
                    <template x-if="checkResult && checkResult.warnings && checkResult.warnings.length > 0">
                        <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 space-y-1">
                            <template x-for="w in checkResult.warnings" :key="w"><div x-text="'• ' + w"></div></template>
                        </div>
                    </template>
                    <template x-if="checkResult && checkResult.alternatives.length > 0">
                        <div class="space-y-1.5">
                            <div class="text-gcn-muted font-medium">Klik op een voorgesteld alternatief om over te nemen:</div>
                            <template x-for="alt in checkResult.alternatives" :key="alt.date">
                                <button type="button" @click="applyAlternative(alt)" class="w-full text-left p-2.5 rounded-xl bg-gcn-ice-soft border border-gcn-ice/70 hover:border-gcn-green cursor-pointer transition">
                                    <strong class="text-gcn-green-darker" x-text="alt.date_label"></strong> — <span x-text="alt.crew_names.join(' & ') + ' (' + alt.vehicle_name + ')'"></span>
                                </button>
                            </template>
                        </div>
                    </template>
                    <template x-if="checkResult && checkResult.conflicts.length === 0">
                        <div class="p-2.5 rounded-xl bg-gcn-green-soft border border-gcn-green-border text-gcn-green-darker font-medium">✓ Geen conflicten: materiaal, ploeg en materieel beschikbaar.</div>
                    </template>
                </div>

                <div class="flex gap-2 pt-1">
                    <button type="button" @click="runCheck()" class="btn-apple-secondary px-3.5 py-2 text-xs">Controleer</button>
                    <button type="submit" class="btn-apple-primary flex-1 py-2 text-xs">Planning opslaan</button>
                </div>
            </form>
        </div>

        {{-- Planbord lijst + Verlof --}}
        <div class="xl:col-span-2 space-y-6">
            <div class="apple-card overflow-hidden">
                <div class="px-6 py-4 border-b border-gcn-border/80 flex items-center justify-between">
                    <h2 class="font-semibold text-gcn-slate text-sm">Planbord</h2>
                    <span class="px-2.5 py-0.5 rounded-full bg-gcn-canvas text-xs font-medium text-gcn-slate-light">{{ $schedules->count() }} ingepland</span>
                </div>
                <div class="divide-y divide-gcn-border/70">
                    @foreach($schedules as $sched)
                        @php $mat = $sched->project->materialStatusSummary(); @endphp
                        <div class="px-6 py-4 space-y-2 hover:bg-gcn-surface/70 transition">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="font-bold text-gcn-slate">{{ $sched->planned_date->translatedFormat('D d-m-Y') }} • {{ $sched->start_time }}–{{ $sched->end_time }}</span>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-gcn-surface border border-gcn-border text-gcn-slate">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $sched->status === 'definitief' || $sched->status === 'in_uitvoering' ? 'bg-gcn-green' : 'bg-amber-400' }}"></span>
                                            {{ $sched->statusMeta()['label'] }}
                                        </span>
                                        <span class="text-gcn-muted">• Werkduur {{ $sched->estimated_hours }} u • Reistijd ~{{ $sched->travel_minutes }} min</span>
                                    </div>
                                    <a href="{{ route('projects.show', $sched->project) }}" class="mt-1 block text-sm font-semibold text-gcn-slate hover:text-gcn-green-darker">
                                        {{ $sched->project->calculation_number }} — {{ $sched->project->title }}
                                    </a>
                                    <div class="text-xs text-gcn-muted mt-0.5">
                                        {{ $sched->project->site_address }}, {{ $sched->project->site_city }}
                                        • Materiaalstatus: <strong class="{{ $mat['ready'] ? 'text-gcn-green-darker' : 'text-amber-700' }}">{{ $mat['label'] }}</strong>
                                        @if($sched->project->agreed_execution_date)
                                            • Afgesproken datum: {{ $sched->project->agreed_execution_date->format('d-m-Y') }}
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if($sched->status === 'voorlopig')
                                        <form action="{{ route('planning.promote', $sched) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn-apple-primary px-3 py-1.5 text-xs">Definitief inplannen</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('execution.index', ['project_id' => $sched->project_id]) }}" class="btn-apple-secondary px-3 py-1.5 text-xs">Werkpakket →</a>
                                </div>
                            </div>
                            <div class="text-xs text-gcn-slate-light flex flex-wrap gap-x-4 gap-y-1 pt-1">
                                <span><strong>Ploeg:</strong> {{ collect($sched->crew_user_ids ?? [])->map(fn($id) => $usersMap[$id]->name ?? '#'.$id)->implode(', ') }}</span>
                                <span><strong>Voertuig & hulpmiddelen:</strong> {{ collect($sched->resource_ids ?? [])->map(fn($id) => ($resourcesMap[$id]->code ?? '').' '.($resourcesMap[$id]->name ?? ''))->implode(', ') }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="apple-card p-6 space-y-4 text-xs">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-gcn-slate text-sm">Verlof & beschikbaarheid medewerkers</h3>
                    <button @click="showLeaveForm = !showLeaveForm" class="btn-apple-secondary px-3 py-1.5 text-xs" x-text="showLeaveForm ? 'Sluiten' : '+ Verlof / afwezigheid'"></button>
                </div>

                <form x-show="showLeaveForm" x-cloak x-transition action="{{ route('planning.leave.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-2 p-3.5 rounded-xl bg-gcn-surface border border-gcn-border">
                    @csrf
                    <select name="user_id" required class="border border-gcn-border bg-white px-2 py-1.5">
                        @foreach($monteurs as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach
                    </select>
                    <input type="date" name="start_date" value="{{ now()->addDays(2)->format('Y-m-d') }}" required class="border border-gcn-border bg-white px-2 py-1.5">
                    <input type="date" name="end_date" value="{{ now()->addDays(2)->format('Y-m-d') }}" required class="border border-gcn-border bg-white px-2 py-1.5">
                    <div class="flex gap-1.5">
                        <input type="text" name="reason" required placeholder="Reden" class="w-full border border-gcn-border bg-white px-2 py-1.5">
                        <button type="submit" class="btn-apple-dark px-3 text-xs">Opslaan</button>
                    </div>
                </form>

                <div class="divide-y divide-gcn-border/70">
                    @foreach($leaves as $lv)
                        <div class="py-2.5 flex justify-between items-center">
                            <span><strong class="text-gcn-slate">{{ $lv->user->name }}</strong> <span class="text-gcn-muted">— {{ $lv->reason }}</span></span>
                            <span class="text-gcn-slate-light tabular-nums">{{ $lv->start_date->format('d-m') }} t/m {{ $lv->end_date->format('d-m-Y') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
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
