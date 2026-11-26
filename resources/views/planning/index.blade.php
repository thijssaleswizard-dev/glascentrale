@extends('layouts.app')

@section('title', 'Planning')
@section('header', 'Planning')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 fi-section overflow-hidden">
        <h2 class="px-6 py-4 font-semibold">Planbord</h2>
        <div class="divide-y divide-zinc-100 border-t border-zinc-100">
            @foreach($schedules as $sched)
                <div class="px-6 py-3.5 flex items-center justify-between gap-4 text-sm">
                    <div>
                        <a href="{{ route('projects.show', $sched->project) }}" class="font-semibold hover:text-gcn-green-darker">{{ $sched->project->customer->name }}</a>
                        <div class="text-xs text-zinc-400">{{ $sched->planned_date->translatedFormat('D d-m') }} · {{ $sched->start_time }} · {{ collect($sched->crew_user_ids ?? [])->map(fn($id) => explode(' ', $usersMap[$id]->name ?? '')[0])->implode(', ') }}</div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="fi-badge {{ in_array($sched->status, ['definitief', 'in_uitvoering']) ? 'fi-badge-success' : 'fi-badge-warning' }}">{{ $sched->statusMeta()['label'] }}</span>
                        @if($sched->status === 'voorlopig')
                            <form action="{{ route('planning.promote', $sched) }}" method="POST">@csrf<button class="text-xs text-gcn-green-darker hover:underline cursor-pointer">Definitief</button></form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="fi-section p-6" x-data="plannerWidget('{{ route('planning.check') }}', '{{ csrf_token() }}')">
        <h2 class="font-semibold mb-4">Inplannen</h2>
        <form action="{{ route('planning.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <select name="project_id" x-model="projectId" @change="runCheck()" required class="w-full px-2.5 py-2">
                @foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->customer->name }} · {{ $p->site_city }}</option>@endforeach
            </select>
            <div class="grid grid-cols-2 gap-2">
                <input type="date" name="planned_date" x-model="plannedDate" @change="runCheck()" required class="px-2.5 py-2">
                <select name="status" x-model="status" @change="runCheck()" class="px-2.5 py-2"><option value="definitief">Definitief</option><option value="voorlopig">Voorlopig</option></select>
            </div>
            <input type="hidden" name="start_time" value="07:30"><input type="hidden" name="end_time" value="16:00"><input type="hidden" name="estimated_hours" value="8">
            <div class="space-y-1.5">
                @foreach($monteurs as $m)
                    <label class="flex items-center gap-2"><input type="checkbox" name="crew_user_ids[]" value="{{ $m->id }}" x-model="crewIds" @change="runCheck()"> {{ $m->name }}</label>
                @endforeach
            </div>
            <div class="space-y-1.5 pt-1">
                @foreach($resources as $res)
                    <label class="flex items-center gap-2 text-zinc-500"><input type="checkbox" name="resource_ids[]" value="{{ $res->id }}" x-model="resourceIds" @change="runCheck()"> {{ $res->name }}</label>
                @endforeach
            </div>
            <div x-show="checkResult" x-cloak class="space-y-1.5">
                <template x-if="checkResult && checkResult.conflicts.length > 0">
                    <div class="p-3 rounded-lg bg-red-50 text-red-800 space-y-1"><template x-for="c in checkResult.conflicts" :key="c.message"><div x-text="c.message"></div></template></div>
                </template>
                <template x-if="checkResult && checkResult.alternatives.length > 0">
                    <div class="space-y-1">
                        <template x-for="alt in checkResult.alternatives" :key="alt.date">
                            <button type="button" @click="applyAlternative(alt)" class="w-full text-left p-2.5 rounded-lg bg-zinc-50 hover:bg-zinc-100 cursor-pointer" x-text="'Alternatief: ' + alt.date_label"></button>
                        </template>
                    </div>
                </template>
                <template x-if="checkResult && checkResult.conflicts.length === 0"><div class="p-2.5 rounded-lg bg-gcn-green-soft text-gcn-green-darker">Geen conflicten.</div></template>
            </div>
            <button type="submit" class="fi-btn-primary w-full py-2">Opslaan</button>
        </form>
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
